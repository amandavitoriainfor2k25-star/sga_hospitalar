<?php
// Arquivo: includes/pdf.php
// Gerador de PDF simples (sem bibliotecas externas) usado por consulta_pdf.php.
// Usa as fontes padrão Helvetica / Helvetica-Bold (acentos em português funcionam).

class PdfSimples
{
    private $paginas = [];      // conteúdo de cada página
    private $atual = '';        // conteúdo da página em montagem
    private $y;                 // posição vertical atual
    private $largura = 595;     // A4 em pontos
    private $altura = 842;
    private $margem = 50;

    // Larguras da Helvetica (caracteres 32 a 126), em milésimos de ponto
    private $w = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,
        556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,
        1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,
        667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,
        333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,
        556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];

    public function __construct()
    {
        $this->novaPagina();
    }

    private function novaPagina()
    {
        if ($this->atual !== '') {
            $this->paginas[] = $this->atual;
        }
        $this->atual = '';
        $this->y = $this->altura - $this->margem;
    }

    private function converter($txt)
    {
        $txt = (string) $txt;
        $r = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $txt);
        return $r === false ? $txt : $r;
    }

    private function larguraTexto($txt, $tam, $negrito = false)
    {
        $total = 0;
        $n = strlen($txt);
        for ($i = 0; $i < $n; $i++) {
            $c = ord($txt[$i]);
            $total += ($c >= 32 && $c <= 126) ? $this->w[$c - 32] : 556;
        }
        $total = $total * $tam / 1000;
        return $negrito ? $total * 1.08 : $total;
    }

    private function escapar($txt)
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $txt);
    }

    // Quebra o texto em linhas que cabem na largura disponível
    private function quebrar($txt, $tam, $larguraMax, $negrito = false)
    {
        $linhas = [];
        foreach (preg_split('/\r\n|\r|\n/', $txt) as $paragrafo) {
            $palavras = preg_split('/\s+/', trim($paragrafo));
            $linha = '';
            foreach ($palavras as $p) {
                $teste = $linha === '' ? $p : $linha . ' ' . $p;
                if ($this->larguraTexto($teste, $tam, $negrito) <= $larguraMax) {
                    $linha = $teste;
                } else {
                    if ($linha !== '') {
                        $linhas[] = $linha;
                    }
                    $linha = $p;
                }
            }
            $linhas[] = $linha;
        }
        return $linhas;
    }

    private function escreverLinhas($linhas, $tam, $negrito, $x, $espaco)
    {
        $fonte = $negrito ? 'F2' : 'F1';
        foreach ($linhas as $l) {
            if ($this->y - $tam < $this->margem) {
                $this->novaPagina();
            }
            $this->y -= $tam;
            $this->atual .= sprintf("BT /%s %d Tf %.2f %.2f Td (%s) Tj ET\n",
                $fonte, $tam, $x, $this->y, $this->escapar($l));
            $this->y -= $espaco;
        }
    }

    public function titulo($txt)
    {
        $txt = $this->converter($txt);
        $linhas = $this->quebrar($txt, 15, $this->largura - 2 * $this->margem, true);
        $this->escreverLinhas($linhas, 15, true, $this->margem, 6);
    }

    public function subtitulo($txt)
    {
        $txt = $this->converter($txt);
        $linhas = $this->quebrar($txt, 12, $this->largura - 2 * $this->margem, true);
        $this->y -= 4;
        $this->escreverLinhas($linhas, 12, true, $this->margem, 4);
        // linha fina abaixo do subtítulo
        $this->atual .= sprintf("0.5 w %.2f %.2f m %.2f %.2f l S\n",
            $this->margem, $this->y + 2, $this->largura - $this->margem, $this->y + 2);
        $this->y -= 4;
    }

    public function campo($rotulo, $valor)
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            $valor = '-';
        }
        $texto = $this->converter($rotulo . ': ' . $valor);
        $linhas = $this->quebrar($texto, 10, $this->largura - 2 * $this->margem, false);
        $this->escreverLinhas($linhas, 10, false, $this->margem, 4);
    }

    public function linhaVazia()
    {
        $this->y -= 10;
    }

    // Envia o PDF para o navegador
    public function mostrar($nome = 'documento.pdf')
    {
        $this->paginas[] = $this->atual;
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $total = count($this->paginas);
        for ($i = 0; $i < $total; $i++) {
            $kids[] = (5 + $i * 2) . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->paginas as $i => $conteudo) {
            $idPag = 5 + $i * 2;
            $idCont = $idPag + 1;
            $objs[$idPag] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->largura . ' ' . $this->altura . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $idCont . ' 0 R >>';
            $objs[$idCont] = "<< /Length " . strlen($conteudo) . " >>\nstream\n" . $conteudo . "endstream";
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        ksort($objs);
        foreach ($objs as $id => $corpo) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $corpo . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $nome . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}
