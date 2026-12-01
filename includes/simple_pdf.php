<?php
// Simple PDF Generator for Incident Export
class SimplePDF {
    private $buffer = '';
    private $width = 595.28; // A4 width in points
    private $height = 841.89; // A4 height in points
    private $x = 20;
    private $y = 20;
    private $lineHeight = 12;
    private $fontSize = 10;
    
    public function __construct() {
        $this->buffer = "%PDF-1.4\n";
    }
    
    public function SetFont($family, $size = 10) {
        $this->fontSize = $size;
    }
    
    public function Cell($w, $h, $txt, $border = 0) {
        $this->buffer .= "BT\n";
        $this->buffer .= sprintf("/F1 %.1F Tf\n", $this->fontSize);
        $this->buffer .= sprintf("%.1F %.1F Td\n", $this->x, $this->height - $this->y);
        $this->buffer .= "(" . $this->escape($txt) . ") Tj\n";
        $this->buffer .= "ET\n";
        $this->x += $w;
    }
    
    public function Ln($h = null) {
        if ($h === null) {
            $h = $this->lineHeight;
        }
        $this->x = 20;
        $this->y += $h;
    }
    
    public function MultiCell($w, $h, $txt, $border = 0) {
        $this->Cell($w, $h, $txt, $border);
        $this->Ln($h);
    }
    
    private function escape($s) {
        return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $s);
    }
    
    public function Output($name = 'document.pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        echo $this->buffer;
        exit;
    }
}
