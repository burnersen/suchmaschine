<?php defined('SM_VERSION') || exit;
/* Werkzeug „Rechner“: Rechner im Suchfeld. Eigener kleiner Parser, kein eval */

function smCardCalc(string $raw): ?array
{
    $e = trim($raw);
    $e = preg_replace('/^=\s*|\s*=\s*$/u', '', $e);
    $e = str_replace(['×', '·', '÷', '−', '–', '√', '²', '³', 'π'], ['*', '*', '/', '-', '-', 'sqrt', '^2', '^3', 'pi'], $e);
    $low = mb_strtolower($e);
    // „10 % von 200“, „15% of 80“
    $low = preg_replace('/([\d.,]+)\s*%\s*(?:von|of|vom)\s*([\d.,]+)/u', '($2*$1/100)', $low);
    $low = preg_replace('/\b(wurzel|wurzel aus|sqrt of|root)\b\s*/u', 'sqrt', $low);
    if (!preg_match('/^[\d\s.,+\-*\/^%()a-z]+$/', $low)) return null;
    if (preg_match('/[a-z]/', preg_replace('/sqrt|pi|mod/', '', $low))) return null;
    if (!preg_match('/\d|pi/', $low)) return null;
    // Muss nach Rechnung aussehen: ein Operator zwischen Werten, eine Funktion, oder ein = am Anfang
    $isCalc = preg_match('/[\d)i]\s*([+*\/^%]|mod|-(?=\s*[\d(sp]))\s*[\d(sp.]?/', $low) || strpos($low, 'sqrt') !== false || preg_match('/^\s*=/', $raw);
    if (!$isCalc) return null;
    // Nichts, was eher ein Datum, eine Telefonnummer oder eine Version ist
    if (preg_match('/^\d{1,4}([.\/-])\d{1,2}\1\d{1,4}$/', trim($low)) || preg_match('/^\d{3,}(-\d{2,}){2,}$/', trim($low))
        || preg_match('/^(19|20)\d\d\s*[-\/]\s*(19|20)?\d\d$/', trim($low))) return null;
    $p = new SmCalc($low);
    try {
        $v = $p->run();
    } catch (RuntimeException $ex) {
        return $ex->getMessage() === 'div0' ? ['type' => 'calc', 'expr' => trim($raw), 'result' => t('nicht definiert (Division durch 0)'), 'value' => ''] : null;
    }
    if (!is_finite($v)) return null;
    return ['type' => 'calc', 'expr' => trim(preg_replace('/^=\s*|\s*=\s*$/u', '', $raw)), 'result' => smFmtNumber($v), 'value' => rtrim(rtrim(sprintf('%.12F', $v), '0'), '.')];
}

/**
 * Rechnet + - * / ^ % mod, Klammern, sqrt(), pi. Prozent wie im Taschenrechner: 200 + 10% = 220, 50 * 10% = 5.
 * Rekursiver Abstieg, keine Ausführung von Code.
 */
class SmCalc
{
    private $t = [];
    private $i = 0;

    public function __construct(string $s)
    {
        $pos = 0;
        $len = strlen($s);
        while ($pos < $len) {
            if (!preg_match('/\s*(\d[\d.,]*|\.\d+|sqrt|pi|mod|[+\-*\/^%()])\s*/A', $s, $m, 0, $pos)) throw new RuntimeException('syntax');
            $this->t[] = $m[1];
            $pos += strlen($m[0]);
            if (count($this->t) > 200) throw new RuntimeException('long');
        }
    }

    public function run(): float
    {
        $v = $this->expr(0);
        if ($this->i < count($this->t)) throw new RuntimeException('syntax');
        return $v;
    }

    private function peek(): ?string { return $this->t[$this->i] ?? null; }
    private function next(): ?string { return $this->t[$this->i++] ?? null; }

    private function expr(int $depth): float
    {
        if ($depth > 50) throw new RuntimeException('deep');
        $v = $this->term($depth);
        while (($op = $this->peek()) === '+' || $op === '-') {
            $this->i++;
            [$r, $pct] = $this->termPct($depth);
            $r = $pct ? $v * $r / 100 : $r;     // 200 + 10% → 200 + 20
            $v = $op === '+' ? $v + $r : $v - $r;
        }
        return $v;
    }

    /** Ein Summand. Steht er allein als „x%“ da, merkt sich das der Aufrufer. */
    private function termPct(int $depth): array
    {
        $start = $this->i;
        $v = $this->term($depth);
        $pct = $this->i - $start === 2 && ($this->t[$start + 1] ?? '') === '%';
        return $pct ? [$v * 100, true] : [$v, false];
    }

    private function term(int $depth): float
    {
        $v = $this->power($depth);
        while (true) {
            $op = $this->peek();
            if ($op === '*' || $op === '/' || $op === 'mod') {
                $this->i++;
                $r = $this->power($depth);
                if ($op === '*') $v *= $r;
                elseif ($r == 0) throw new RuntimeException('div0');
                elseif ($op === '/') $v /= $r;
                else $v = fmod($v, $r);
            } elseif ($op === '(' || $op === 'sqrt' || $op === 'pi') {
                $v *= $this->power($depth);          // 2(3+4), 2pi
            } else {
                return $v;
            }
        }
    }

    private function power(int $depth): float
    {
        $b = $this->unary($depth);
        if ($this->peek() === '^') {
            $this->i++;
            $e = $this->power($depth + 1);
            if (abs($e) > 1000) throw new RuntimeException('big');
            $b = $b ** $e;
            if (is_nan($b)) throw new RuntimeException('nan');
        }
        return $b;
    }

    private function unary(int $depth): float
    {
        $t = $this->peek();
        if ($t === '-') { $this->i++; return -$this->unary($depth); }
        if ($t === '+') { $this->i++; return $this->unary($depth); }
        $v = $this->primary($depth);
        while ($this->peek() === '%') {
            // „x%“ ist x/100, außer direkt als Summand (das erledigt termPct)
            $this->i++;
            $v /= 100;
        }
        return $v;
    }

    private function primary(int $depth): float
    {
        $t = $this->next();
        if ($t === null) throw new RuntimeException('end');
        if ($t === '(') {
            $v = $this->expr($depth + 1);
            if ($this->next() !== ')') throw new RuntimeException('paren');
            return $v;
        }
        if ($t === 'pi') return M_PI;
        if ($t === 'sqrt') {
            $v = $this->unary($depth + 1);
            if ($v < 0) throw new RuntimeException('nan');
            return sqrt($v);
        }
        $n = smParseNumber($t);
        if ($n === null) throw new RuntimeException('num');
        return $n;
    }
}
