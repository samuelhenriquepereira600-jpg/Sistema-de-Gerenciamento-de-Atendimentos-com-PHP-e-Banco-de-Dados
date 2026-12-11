<?php
declare(strict_types=1);

/**
 * Gerador de PDF mínimo, sem bibliotecas externas (PDF 1.4, fonte Helvetica).
 * Suporta títulos, pares rótulo/valor, parágrafos com quebra de linha,
 * separadores, múltiplas páginas e rodapé com numeração.
 */
class PdfSimples
{
    private const W = 595;   // A4 em pontos
    private const H = 842;
    private const ML = 50;
    private const MR = 50;
    private const MT = 55;
    private const MB = 55;

    /** @var string[] conteúdo de cada página */
    private array $paginas = [];
    private string $cur = '';
    private float $y;
    private string $rodape;

    public function __construct(string $rodape = '')
    {
        $this->rodape = $rodape;
        $this->novaPagina();
    }

    private function novaPagina(): void
    {
        if ($this->cur !== '') {
            $this->paginas[] = $this->cur;
        }
        $this->cur = '';
        $this->y = self::H - self::MT;
    }

    private function enc(string $s): string
    {
        $r = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
        return $r === false ? $s : $r;
    }

    private function esc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    private function garantir(float $h): void
    {
        if ($this->y - $h < self::MB) {
            $this->novaPagina();
        }
    }

    private function texto(float $x, float $y, string $s, int $tam, bool $negrito = false): void
    {
        $this->cur .= sprintf(
            "BT /%s %d Tf %.2f %.2f Td (%s) Tj ET\n",
            $negrito ? 'F2' : 'F1',
            $tam,
            $x,
            $y,
            $this->esc($this->enc($s))
        );
    }

    private function quebrar(string $s, int $tam, float $largura): array
    {
        $max = max(10, (int)floor($largura / ($tam * 0.52)));
        $linhas = [];
        foreach (preg_split('/\R/u', $s) ?: [''] as $par) {
            $w = wordwrap($this->enc($par), $max, "\n", true);
            foreach (explode("\n", $w) as $l) {
                $linhas[] = $l;
            }
        }
        return $linhas;
    }

    public function titulo(string $t, int $tam = 15): void
    {
        $this->garantir($tam + 12);
        $this->texto(self::ML, $this->y, $t, $tam, true);
        $this->y -= $tam + 8;
    }

    public function texto_simples(string $t, int $tam = 9): void
    {
        $this->garantir($tam + 4);
        $this->texto(self::ML, $this->y, $t, $tam);
        $this->y -= $tam + 4;
    }

    public function secao(string $t): void
    {
        $this->garantir(40);
        $this->y -= 8;
        $this->cur .= sprintf("0.90 0.90 0.90 rg %.2f %.2f %.2f %.2f re f 0 g\n",
            self::ML, $this->y - 4, self::W - self::ML - self::MR, 17);
        $this->texto(self::ML + 4, $this->y, $t, 11, true);
        $this->y -= 22;
    }

    public function campo(string $rotulo, string $valor, int $tam = 10): void
    {
        $recuo = 150;
        $linhas = $this->quebrar($valor === '' ? '-' : $valor, $tam, self::W - self::ML - self::MR - $recuo);
        $this->garantir($tam + 6);
        $this->texto(self::ML, $this->y, $rotulo . ':', $tam, true);
        foreach ($linhas as $i => $l) {
            if ($i > 0) {
                $this->garantir($tam + 3);
            }
            $this->cur .= sprintf("BT /F1 %d Tf %.2f %.2f Td (%s) Tj ET\n",
                $tam, self::ML + $recuo, $this->y, $this->esc($l));
            $this->y -= $tam + 3;
        }
        $this->y -= 2;
    }

    public function linha(): void
    {
        $this->garantir(10);
        $this->cur .= sprintf("0.5 w %.2f %.2f m %.2f %.2f l S\n",
            self::ML, $this->y, self::W - self::MR, $this->y);
        $this->y -= 10;
    }

    public function espaco(float $h = 10): void
    {
        $this->y -= $h;
    }

    public function saida(): string
    {
        if ($this->cur !== '') {
            $this->paginas[] = $this->cur;
            $this->cur = '';
        }
        $total = count($this->paginas);
        foreach ($this->paginas as $i => $conteudo) {
            $rod = sprintf("0.5 w %.2f 42 m %.2f 42 l S\n", self::ML, self::W - self::MR);
            $rod .= sprintf("BT /F1 8 Tf %.2f 30 Td (%s) Tj ET\n", self::ML, $this->esc($this->enc($this->rodape)));
            $rod .= sprintf("BT /F1 8 Tf %.2f 30 Td (%s) Tj ET\n", self::W - self::MR - 60,
                $this->esc($this->enc('Página ' . ($i + 1) . ' de ' . $total)));
            $this->paginas[$i] = $conteudo . $rod;
        }

        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $total; $i++) {
            $kids[] = (5 + $i * 2) . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->paginas as $i => $conteudo) {
            $p = 5 + $i * 2;
            $objs[$p] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::W . ' ' . self::H . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . ($p + 1) . ' 0 R >>';
            $objs[$p + 1] = '<< /Length ' . strlen($conteudo) . " >>\nstream\n" . $conteudo . 'endstream';
        }

        $pdf = "%PDF-1.4\n";
        $offs = [];
        ksort($objs);
        foreach ($objs as $n => $corpo) {
            $offs[$n] = strlen($pdf);
            $pdf .= "$n 0 obj\n$corpo\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($n = 1; $n <= $max; $n++) {
            $pdf .= sprintf("%010d 00000 n \n", $offs[$n]);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
        return $pdf;
    }
}
