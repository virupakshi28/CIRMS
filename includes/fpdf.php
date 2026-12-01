<?php
// FPDF Library - Lightweight PDF generation
// This is a minimal implementation for PDF generation

class FPDF {
    protected $page;
    protected $n;
    protected $offsets;
    protected $buffer;
    protected $pages;
    protected $state;
    protected $compress;
    protected $k;
    protected $DefOrientation;
    protected $CurOrientation;
    protected $StdPageSizes;
    protected $DefPageSize;
    protected $CurPageSize;
    protected $PageSizes;
    protected $wPt;
    protected $hPt;
    protected $w;
    protected $h;
    protected $lMargin;
    protected $tMargin;
    protected $rMargin;
    protected $bMargin;
    protected $cMargin;
    protected $x;
    protected $y;
    protected $lasth;
    protected $LineWidth;
    protected $FontFamily;
    protected $FontStyle;
    protected $FontSizePt;
    protected $FontSize;
    protected $CurrentFont;
    protected $fonts;
    protected $FontFiles;
    protected $images;
    protected $PageLinks;
    protected $links;
    protected $AutoPageBreak;
    protected $PageBreakTrigger;
    protected $InHeader;
    protected $InFooter;
    protected $AliasNbPages;
    protected $PDFVersion;
    protected $title;
    protected $subject;
    protected $author;
    protected $keywords;
    protected $creator;

    public function __construct($orientation='P', $unit='mm', $size='A4') {
        $this->state = 0;
        $this->page = 0;
        $this->n = 2;
        $this->offsets = array();
        $this->buffer = '';
        $this->pages = array();
        $this->state = 0;
        $this->fonts = array();
        $this->FontFiles = array();
        $this->images = array();
        $this->PageLinks = array();
        $this->links = array();
        $this->InHeader = false;
        $this->InFooter = false;
        $this->AliasNbPages = '{nb}';
        $this->PDFVersion = '1.3';
        
        $this->k = 1;
        $this->DefOrientation = $orientation;
        $this->CurOrientation = $orientation;
        $this->StdPageSizes = array(
            'a3' => array(841.89, 1190.55),
            'a4' => array(595.28, 841.89),
            'a5' => array(420.94, 595.28),
            'letter' => array(612, 792),
            'legal' => array(612, 1008)
        );
        
        if (is_string($size)) {
            $size = strtolower($size);
            if (!isset($this->StdPageSizes[$size])) {
                $this->Error('Unknown page size: ' . $size);
            }
            $size = $this->StdPageSizes[$size];
        }
        $this->DefPageSize = $size;
        $this->CurPageSize = $size;
        
        $this->PageSizes[$this->page] = array($this->wPt, $this->hPt);
        
        $this->bMargin = 20;
        $this->cMargin = 0;
        $this->AutoPageBreak = true;
        $this->PageBreakTrigger = $this->h - $this->bMargin;
        
        $this->SetCreator('FPDF');
        $this->SetAuthor('FPDF');
        $this->SetTitle('Untitled');
        $this->SetSubject('Untitled');
        $this->SetKeywords('FPDF');
        
        if ($unit == 'pt') {
            $this->k = 1;
        } elseif ($unit == 'mm') {
            $this->k = 72 / 25.4;
        } elseif ($unit == 'cm') {
            $this->k = 72 / 2.54;
        } elseif ($unit == 'in') {
            $this->k = 72;
        } else {
            $this->Error('Incorrect unit: ' . $unit);
        }
        
        $this->SetMargins($this->lMargin, $this->tMargin, $this->rMargin);
        $this->SetAutoPageBreak(true, $this->bMargin);
        $this->SetDisplayMode('fullwidth');
    }

    public function SetMargins($left, $top, $right = null) {
        $this->lMargin = $left;
        $this->tMargin = $top;
        if ($right === null) {
            $right = $left;
        }
        $this->rMargin = $right;
    }

    public function SetLeftMargin($margin) {
        $this->lMargin = $margin;
        if ($this->page > 0 && $this->x < $margin) {
            $this->x = $margin;
        }
    }

    public function SetTopMargin($margin) {
        $this->tMargin = $margin;
    }

    public function SetRightMargin($margin) {
        $this->rMargin = $margin;
    }

    public function SetAutoPageBreak($auto, $margin = 0) {
        $this->AutoPageBreak = $auto;
        $this->bMargin = $margin;
        $this->PageBreakTrigger = $this->h - $margin;
    }

    public function SetDisplayMode($zoom, $layout = 'continuous') {
        if ($zoom == 'fullpage' || $zoom == 'fullwidth' || $zoom == 'real' || $zoom == 'default' || !is_string($zoom)) {
            $this->ZoomMode = $zoom;
        } else {
            $this->Error('Incorrect zoom display mode: ' . $zoom);
        }
        if ($layout == 'single' || $layout == 'continuous' || $layout == 'two' || $layout == 'default') {
            $this->LayoutMode = $layout;
        } else {
            $this->Error('Incorrect layout display mode: ' . $layout);
        }
    }

    public function SetCompression($compress) {
        $this->compress = $compress;
    }

    public function SetTitle($title, $isUTF8 = false) {
        $this->title = $title;
    }

    public function SetSubject($subject, $isUTF8 = false) {
        $this->subject = $subject;
    }

    public function SetAuthor($author, $isUTF8 = false) {
        $this->author = $author;
    }

    public function SetKeywords($keywords, $isUTF8 = false) {
        $this->keywords = $keywords;
    }

    public function SetCreator($creator, $isUTF8 = false) {
        $this->creator = $creator;
    }

    public function AliasNbPages($alias = '{nb}') {
        $this->AliasNbPages = $alias;
    }

    public function Error($msg) {
        die('<b>FPDF error:</b> ' . $msg);
    }

    public function Open() {
        $this->state = 1;
    }

    public function Close() {
        if ($this->state == 3) {
            return;
        }
        if ($this->page == 0) {
            $this->AddPage();
        }
        $this->InFooter = false;
        $this->_endpage();
        $this->_enddoc();
    }

    public function AddPage($orientation = '', $size = '') {
        if ($this->state == 3) {
            $this->Error('The document is closed');
        }
        $family = $this->FontFamily;
        $style = $this->FontStyle;
        if ($this->underline) {
            $style .= 'U';
        }
        $size = $this->FontSizePt;
        $lw = $this->LineWidth;
        $dc = $this->DrawColor;
        $fc = $this->FillColor;
        $tc = $this->TextColor;
        $cf = $this->ColorFlag;
        if ($this->page > 0) {
            $this->InFooter = false;
            $this->_endpage();
        }
        $this->beginpage($orientation, $size);
        $this->SetFont($family, $style, $size);
        $this->LineWidth = $lw;
        $this->DrawColor = $dc;
        $this->FillColor = $fc;
        $this->TextColor = $tc;
        $this->ColorFlag = $cf;
        $this->InHeader = false;
        $this->InFooter = false;
    }

    protected function beginpage($orientation, $size) {
        $this->page++;
        $this->pages[$this->page] = '';
        $this->state = 2;
        $this->x = $this->lMargin;
        $this->y = $this->tMargin;
        $this->FontFamily = '';
        if ($orientation == '') {
            $orientation = $this->DefOrientation;
        } else {
            $orientation = strtoupper($orientation[0]);
            if ($orientation != $this->DefOrientation) {
                $this->CurOrientation = $orientation;
            }
        }
        if ($size == '') {
            $size = $this->DefPageSize;
        } else {
            if (is_string($size)) {
                $size = strtolower($size);
                if (!isset($this->StdPageSizes[$size])) {
                    $this->Error('Unknown page size: ' . $size);
                }
                $size = $this->StdPageSizes[$size];
            }
            $this->CurPageSize = $size;
        }
        if ($orientation != $this->CurOrientation || $size[0] != $this->CurPageSize[0] || $size[1] != $this->CurPageSize[1]) {
            $this->CurOrientation = $orientation;
            $this->CurPageSize = $size;
        }
        if ($orientation == 'P') {
            $this->w = $size[0] / $this->k;
            $this->h = $size[1] / $this->k;
        } else {
            $this->w = $size[1] / $this->k;
            $this->h = $size[0] / $this->k;
        }
        $this->wPt = $this->w * $this->k;
        $this->hPt = $this->h * $this->k;
        $this->PageBreakTrigger = $this->h - $this->bMargin;
        $this->InFooter = false;
        $this->FontFamily = '';
        $this->FontSize = 12;
        $this->LineWidth = 0.2;
        $this->DrawColor = '0 G';
        $this->FillColor = '0 g';
        $this->TextColor = '0 g';
        $this->ColorFlag = false;
        $this->InHeader = false;
        $this->InFooter = false;
    }

    protected function _endpage() {
        $this->state = 1;
    }

    public function SetFont($family, $style = '', $size = 0) {
        if ($family == '') {
            $family = $this->FontFamily;
        } else {
            $family = strtolower($family);
        }
        $style = strtoupper($style);
        if (strpos($style, 'U') !== false) {
            $this->underline = true;
            $style = str_replace('U', '', $style);
        } else {
            $this->underline = false;
        }
        if ($style == 'IB') {
            $style = 'BI';
        }
        if ($size == 0) {
            $size = $this->FontSizePt;
        }
        if ($this->FontFamily == $family && $this->FontStyle == $style && $this->FontSizePt == $size) {
            return;
        }
        $fontkey = $family . $style;
        if (!isset($this->fonts[$fontkey])) {
            $this->Error('Undefined font: ' . $family . ' ' . $style);
        }
        $this->FontFamily = $family;
        $this->FontStyle = $style;
        $this->FontSizePt = $size;
        $this->FontSize = $size / $this->k;
        $this->CurrentFont = &$this->fonts[$fontkey];
        if ($this->page > 0) {
            $this->_out(sprintf('BT /F%d %.2F Tf ET', $this->CurrentFont['i'], $this->FontSizePt));
        }
    }

    public function SetFontSize($size) {
        $this->FontSizePt = $size;
        $this->FontSize = $size / $this->k;
        if ($this->page > 0) {
            $this->_out(sprintf('BT /F%d %.2F Tf ET', $this->CurrentFont['i'], $this->FontSizePt));
        }
    }

    public function AddFont($family, $style = '', $file = '') {
        $family = strtolower($family);
        if ($file == '') {
            $file = str_replace(' ', '', $family) . strtolower($style) . '.php';
        }
        include($this->FontPath . $file);
        if (!isset($name)) {
            $this->Error('Could not include font definition file');
        }
        $i = count($this->fonts) + 1;
        $this->fonts[$family . $style] = array(
            'i' => $i,
            'type' => $type,
            'name' => $name,
            'desc' => $desc,
            'up' => $up,
            'ut' => $ut,
            'cw' => $cw,
            'enc' => $enc,
            'file' => $file
        );
        if ($diff) {
            $this->fonts[$family . $style]['diff'] = $diff;
        }
        if ($file) {
            $this->FontFiles[$file] = array('length1' => $size1, 'type' => $type);
            if ($type == 'Type1') {
                $this->FontFiles[$file]['length2'] = $size2;
            }
        }
    }

    public function SetLineWidth($width) {
        $this->LineWidth = $width;
        if ($this->page > 0) {
            $this->_out(sprintf('%.2F w', $width * $this->k));
        }
    }

    public function Line($x1, $y1, $x2, $y2) {
        $this->_out(sprintf('%.2F %.2F m %.2F %.2F l S', $x1 * $this->k, ($this->h - $y1) * $this->k, $x2 * $this->k, ($this->h - $y2) * $this->k));
    }

    public function Rect($x, $y, $w, $h, $style = '') {
        if ($style == 'F') {
            $op = 'f';
        } elseif ($style == 'FD' || $style == 'DF') {
            $op = 'B';
        } else {
            $op = 'S';
        }
        $this->_out(sprintf('%.2F %.2F %.2F %.2F re %s', $x * $this->k, ($this->h - $y) * $this->k, $w * $this->k, -$h * $this->k, $op));
    }

    public function AddLink() {
        $n = count($this->links) + 1;
        $this->links[$n] = array(0, 0);
        return $n;
    }

    public function SetLink($link, $y = 0, $page = -1) {
        if ($y == -1) {
            $y = $this->y;
        }
        if ($page == -1) {
            $page = $this->page;
        }
        $this->links[$link] = array($page, $y);
    }

    public function Link($x, $y, $w, $h, $link) {
        $this->PageLinks[$this->page][] = array($x * $this->k, $this->h - $y * $this->k, $w * $this->k, $h * $this->k, $link);
    }

    public function Text($x, $y, $txt) {
        $s = sprintf('BT %.2F %.2F Td (%s) Tj ET', $x * $this->k, ($this->h - $y) * $this->k, $this->_escape($txt));
        if ($this->underline && $txt != '') {
            $s .= ' ' . $this->_dounderline($x, $y, $txt);
        }
        $this->_out($s);
    }

    public function AcceptPageBreak() {
        return $this->AutoPageBreak;
    }

    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '') {
        $k = $this->k;
        if ($this->y + $h > $this->PageBreakTrigger && !$this->InHeader && !$this->InFooter && $this->AcceptPageBreak()) {
            $x = $this->x;
            $y = $this->y;
            $this->AddPage($this->CurOrientation);
            $this->y = $y;
            $this->x = $x;
        }
        if ($w == 0) {
            $w = $this->w - $this->rMargin - $this->x;
        }
        $s = '';
        if ($fill || $border == 1) {
            if ($fill) {
                $op = ($border == 1) ? 'B' : 'f';
            } else {
                $op = 'S';
            }
            $s = sprintf('%.2F %.2F %.2F %.2F re %s ', $this->x * $k, ($this->h - $this->y) * $k, $w * $k, -$h * $k, $op);
        }
        if (is_string($border)) {
            $x = $this->x;
            $y = $this->y;
            if (strpos($border, 'L') !== false) {
                $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - $y) * $k, $x * $k, ($this->h - ($y + $h)) * $k);
            }
            if (strpos($border, 'T') !== false) {
                $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - $y) * $k);
            }
            if (strpos($border, 'R') !== false) {
                $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', ($x + $w) * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k);
            }
            if (strpos($border, 'B') !== false) {
                $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->h - ($y + $h)) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k);
            }
        }
        if ($txt !== '') {
            $txt = str_replace(')', '\\)', str_replace('(', '\\(', str_replace('\\', '\\\\', $txt)));
            $dx = 0;
            if ($align == 'R') {
                $dx = $w - $this->cMargin - $this->GetStringWidth($txt);
            } elseif ($align == 'C') {
                $dx = ($w - $this->GetStringWidth($txt)) / 2;
            }
            if ($this->ColorFlag) {
                $s .= 'q ' . $this->TextColor . ' ';
            }
            $s .= sprintf('BT %.2F %.2F Td (%s) Tj ET', ($this->x + $dx + $this->cMargin) * $k, ($this->h - ($this->y + .5 * $h + .3 * $this->FontSize)) * $k, $txt);
            if ($this->underline) {
                $s .= ' ' . $this->_dounderline($this->x + $dx + $this->cMargin, $this->y + .5 * $h + .3 * $this->FontSize, $txt);
            }
            if ($this->ColorFlag) {
                $s .= ' Q';
            }
            if ($link) {
                $this->Link($this->x + $dx + $this->cMargin, $this->y + .5 * $h - .5 * $this->FontSize, $this->GetStringWidth($txt), $this->FontSize, $link);
            }
        }
        if ($s) {
            $this->_out($s);
        }
        $this->lasth = $h;
        if ($ln == 1) {
            $this->y += $h;
            $this->x = $this->lMargin;
        } elseif ($ln == 2) {
            $this->y += $h;
            $this->x = $this->lMargin;
        } else {
            $this->x += $w;
        }
    }

    public function MultiCell($w, $h, $txt, $border = 0, $align = 'J', $fill = false) {
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0) {
            $w = $this->w - $this->rMargin - $this->x;
        }
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n") {
            $nb--;
        }
        $b = 0;
        if ($border) {
            if ($border == 1) {
                $border = 'LTRB';
                $b = 'LRT';
                $b2 = 'LR';
            } else {
                $b2 = '';
                if (is_int(strpos($border, 'L'))) {
                    $b2 .= 'L';
                }
                if (is_int(strpos($border, 'R'))) {
                    $b2 .= 'R';
                }
                $b = is_int(strpos($border, 'T')) ? $b2 . 'T' : $b2;
            }
        }
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $ns = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                if ($this->ws > 0) {
                    $this->ws = 0;
                    $this->_out('0 Tw');
                }
                $this->Cell($w, $h, substr($s, $j, $i - $j), $b, 2, $align, $fill);
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $ns = 0;
                $nl++;
                $b = $b2;
                continue;
            }
            if ($c == ' ') {
                $sep = $i;
                $ls = $l;
                $ns++;
            }
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j) {
                        $i++;
                    }
                    if ($this->ws > 0) {
                        $this->ws = 0;
                        $this->_out('0 Tw');
                    }
                    $this->Cell($w, $h, substr($s, $j, $i - $j), $b, 2, $align, $fill);
                } else {
                    if ($align == 'J') {
                        $this->ws = ($ns > 1) ? ($wmax - $ls) / 1000 * $this->FontSize / ($ns - 1) : 0;
                        $this->_out(sprintf('%.3F Tw', $this->ws * $this->k));
                    }
                    $this->Cell($w, $h, substr($s, $j, $sep - $j), $b, 2, $align, $fill);
                    $i = $sep + 1;
                }
                $sep = -1;
                $j = $i;
                $l = 0;
                $ns = 0;
                $nl++;
                $b = $b2;
            } else {
                $i++;
            }
        }
        if ($this->ws > 0) {
            $this->ws = 0;
            $this->_out('0 Tw');
        }
        if ($border && is_int(strpos($border, 'B'))) {
            $b .= 'B';
        }
        $this->Cell($w, $h, substr($s, $j, $i), $b, 2, $align, $fill);
        $this->x = $this->lMargin;
    }

    public function Write($h, $txt, $link = '') {
        $cw = &$this->CurrentFont['cw'];
        $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $this->Cell($w, $h, substr($s, $j, $i - $j), 0, 2, '', false, $link);
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if ($c == ' ') {
                $sep = $i;
            }
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($this->x > $this->lMargin) {
                        $this->Cell($w, $h, substr($s, $j, $i - $j), 0, 2, '', false, $link);
                        $i++;
                    } else {
                        $i++;
                    }
                    $sep = -1;
                    $j = $i;
                    $l = 0;
                } else {
                    $this->Cell($w, $h, substr($s, $j, $sep - $j), 0, 2, '', false, $link);
                    $i = $sep + 1;
                    $sep = -1;
                    $j = $i;
                    $l = 0;
                    $nl++;
                }
            } else {
                $i++;
            }
        }
        if ($i != $j) {
            $this->Cell($l / 1000 * $this->FontSize, $h, substr($s, $j), 0, 0, '', false, $link);
        }
    }

    public function Ln($h = null) {
        $this->x = $this->lMargin;
        if ($h === null) {
            $this->y += $this->lasth;
        } else {
            $this->y += $h;
        }
    }

    public function Image($file, $x = null, $y = null, $w = 0, $h = 0, $type = '', $link = '') {
        if (!isset($this->images[$file])) {
            $info = $this->_parsejpg($file);
            $info['i'] = count($this->images) + 1;
            $this->images[$file] = $info;
        }
        $info = $this->images[$file];
        if ($x === null) {
            $x = $this->x;
        }
        if ($y === null) {
            $y = $this->y;
        }
        if ($w == 0) {
            $w = $info['w'] / $this->k;
        }
        if ($h == 0) {
            $h = $info['h'] / $this->k;
        }
        $this->_out(sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /I%d Do Q', $w * $this->k, $h * $this->k, $x * $this->k, ($this->h - ($y + $h)) * $this->k, $info['i']));
        if ($link) {
            $this->Link($x, $y, $w, $h, $link);
        }
    }

    protected function _parsejpg($file) {
        $a = getimagesize($file);
        if (!$a) {
            $this->Error('Missing or incorrect image file: ' . $file);
        }
        if ($a[2] != 2) {
            $this->Error('Not a JPEG image: ' . $file);
        }
        if (!isset($a['channels']) || $a['channels'] != 3) {
            $this->Error('JPEG image must have RGB color space: ' . $file);
        }
        $f = fopen($file, 'rb');
        $data = fread($f, filesize($file));
        fclose($f);
        return array(
            'w' => $a[0],
            'h' => $a[1],
            'cs' => 'DeviceRGB',
            'bpc' => isset($a['bits']) ? $a['bits'] : 8,
            'f' => 'DCTDecode',
            'data' => $data
        );
    }

    public function GetStringWidth($s) {
        $cw = &$this->CurrentFont['cw'];
        $w = 0;
        $l = strlen($s);
        for ($i = 0; $i < $l; $i++) {
            $w += $cw[$s[$i]];
        }
        return $w * $this->FontSize / 1000;
    }

    protected function _escape($s) {
        $s = str_replace('\\', '\\\\', $s);
        $s = str_replace('(', '\\(', $s);
        $s = str_replace(')', '\\)', $s);
        return $s;
    }

    protected function _dounderline($x, $y, $txt) {
        $up = $this->CurrentFont['up'];
        $ut = $this->CurrentFont['ut'];
        $w = $this->GetStringWidth($txt) + $this->ws * substr_count($txt, ' ');
        return sprintf('%.2F %.2F %.2F %.2F re f', $x * $this->k, ($this->h - ($y - $up / 1000 * $this->FontSize)) * $this->k, $w * $this->k, -$ut / 1000 * $this->FontSize * $this->k);
    }

    protected function _out($s) {
        if ($this->state == 2) {
            $this->pages[$this->page] .= $s . "\n";
        } elseif ($this->state == 0) {
            $this->buffer .= $s . "\n";
        }
    }

    protected function _enddoc() {
        $this->_putheader();
        $this->_putpages();
        $this->_putresources();
        $this->_newobj('1 0');
        $this->_out('<</Type /Catalog /Pages ' . $this->n . ' 0 R');
        if ($this->ZoomMode == 'fullpage') {
            $this->_out('/OpenAction [3 0 R /Fit]');
        } elseif ($this->ZoomMode == 'fullwidth') {
            $this->_out('/OpenAction [3 0 R /FitH null]');
        } elseif ($this->ZoomMode == 'real') {
            $this->_out('/OpenAction [3 0 R /XYZ null null 1]');
        } elseif (!is_string($this->ZoomMode)) {
            $this->_out('/OpenAction [3 0 R /XYZ null null ' . sprintf('%.2F', $this->ZoomMode) . ']');
        }
        if ($this->LayoutMode == 'single') {
            $this->_out('/PageLayout /SinglePage');
        } elseif ($this->LayoutMode == 'continuous') {
            $this->_out('/PageLayout /OneColumn');
        } elseif ($this->LayoutMode == 'two') {
            $this->_out('/PageLayout /TwoColumnLeft');
        }
        $this->_out('>>');
        $this->_out('endobj');
        $this->_newobj('2 0');
        $this->_out('<</Producer ' . $this->_textstring('FPDF ' . $this->PDFVersion) . '>>');
        $this->_out('endobj');
        $this->_newobj('3 0');
        $this->_out('<</Type /Pages /Count ' . $this->page . ' /Kids [');
        for ($i = 1; $i <= $this->page; $i++) {
            $this->_out($this->PageInfo[$i][0] . ' 0 R ');
        }
        $this->_out(']>>');
        $this->_out('endobj');
        $this->_puttrailer();
        $this->_endobj();
        $this->_putstream();
    }

    protected function _putheader() {
        $this->_out('%PDF-1.3');
    }

    protected function _putpages() {
        $nb = $this->page;
        for ($n = 1; $n <= $nb; $n++) {
            $this->PageInfo[$n] = array($this->n + 2 * $n - 1, $this->n + 2 * $n);
            $this->_newobj($this->n + 2 * $n - 1);
            $this->_out('<</Type /Page /Parent ' . ($this->n + 2 * $nb + 1) . ' 0 R');
            $this->_out('/Resources ' . ($this->n + 2 * $n) . ' 0 R');
            if (isset($this->PageLinks[$n])) {
                $annots = '/Annots [';
                foreach ($this->PageLinks[$n] as $pl) {
                    $rect = sprintf('%.2F %.2F %.2F %.2F', $pl[0], $pl[1], $pl[2], $pl[3]);
                    $annots .= '<</Type /Annot /Subtype /Link /Rect [' . $rect . '] /Border [0 0 0] ';
                    if (is_string($pl[4])) {
                        $annots .= '/A <</S /URI /URI ' . $this->_textstring($pl[4]) . '>>>>';
                    } else {
                        $l = $this->links[$pl[4]];
                        if (isset($this->PageInfo[$l[0]])) {
                            $h = isset($this->PageInfo[$l[0]][1]) ? $this->PageInfo[$l[0]][1] : $this->PageInfo[$l[0]][0] + 1;
                            $annots .= sprintf('/Dest [%d 0 R /XYZ 0 %.2F null]>>', $h, ($this->h - $l[1]) * $this->k);
                        }
                    }
                }
                $this->_out($annots . ']');
            }
            $this->_out('/Contents ' . ($this->n + 2 * $n - 1 + 1) . ' 0 R>>');
            $this->_out('endobj');
            $this->_newobj($this->n + 2 * $n - 1 + 1);
            $this->_out('<<');
            $this->_putstream($this->pages[$n]);
            $this->_out('endobj');
        }
        $this->_newobj($this->n + 2 * $nb + 1);
        $this->_out('<</Type /Pages /Count ' . $nb . ' /Kids [');
        for ($i = 1; $i <= $nb; $i++) {
            $this->_out($this->PageInfo[$i][0] . ' 0 R ');
        }
        $this->_out(']>>');
        $this->_out('endobj');
    }

    protected function _putresources() {
        $this->_putfonts();
        $this->_putimages();
    }

    protected function _putfonts() {
        $nf = $this->n;
        foreach ($this->fonts as $k => $font) {
            $this->fonts[$k]['n'] = $this->n + 1;
            $type = $font['type'];
            $name = $font['name'];
            if ($type == 'Core') {
                $this->_newobj($this->n + 1);
                $this->_out('<</Type /Font');
                $this->_out('/BaseFont /' . $name);
                $this->_out('/Subtype /Type1');
                if ($name != 'Symbol' && $name != 'ZapfDingbats') {
                    $this->_out('/Encoding /WinAnsiEncoding');
                }
                $this->_out('>>');
                $this->_out('endobj');
            }
        }
    }

    protected function _putimages() {
        foreach ($this->images as $file => $info) {
            $this->_newobj($this->n + 1);
            $this->_out('<</Type /XObject');
            $this->_out('/Subtype /Image');
            $this->_out('/Width ' . $info['w']);
            $this->_out('/Height ' . $info['h']);
            $this->_out('/ColorSpace /' . $info['cs']);
            if ($info['cs'] == 'DeviceRGB') {
                $this->_out('/BitsPerComponent 8');
            }
            $this->_out('/Filter /' . $info['f']);
            $this->_out('/Length ' . strlen($info['data']));
            $this->_out('>>');
            $this->_putstream($info['data']);
            $this->_out('endobj');
        }
    }

    protected function _puttrailer() {
        $this->_out('/Size ' . ($this->n + 1));
        $this->_out('/Root 1 0 R');
        $this->_out('/Info 2 0 R');
    }

    protected function _endobj() {
        $this->_out('endobj');
    }

    protected function _newobj($n) {
        $this->n = $n;
        $this->offsets[$n] = strlen($this->buffer);
        $this->_out($n . ' 0 obj');
    }

    protected function _putstream($data) {
        $this->_out('stream');
        $this->_out($data);
        $this->_out('endstream');
    }

    protected function _textstring($s) {
        return '(' . $this->_escape($s) . ')';
    }

    public function Output($name = '', $dest = '') {
        $this->Close();
        if ($dest == '') {
            $dest = 'I';
        }
        if ($dest == 'I') {
            if (PHP_SAPI != 'cli') {
                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; filename="' . $name . '"');
                header('Cache-Control: private, max-age=0, must-revalidate');
                header('Pragma: public');
            }
            echo $this->buffer;
        } elseif ($dest == 'D') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            echo $this->buffer;
        } elseif ($dest == 'F') {
            $f = fopen($name, 'wb');
            fwrite($f, $this->buffer);
            fclose($f);
        } elseif ($dest == 'S') {
            return $this->buffer;
        }
        return '';
    }
}

// Initialize core fonts
FPDF::$fonts = array(
    'courier' => array('i' => 1, 'type' => 'Core', 'name' => 'Courier', 'up' => -100, 'ut' => 50, 'cw' => array(
        chr(0)=>600,chr(1)=>600,chr(2)=>600,chr(3)=>600,chr(4)=>600,chr(5)=>600,chr(6)=>600,chr(7)=>600,
        chr(8)=>600,chr(9)=>600,chr(10)=>600,chr(11)=>600,chr(12)=>600,chr(13)=>600,chr(14)=>600,chr(15)=>600,
        chr(16)=>600,chr(17)=>600,chr(18)=>600,chr(19)=>600,chr(20)=>600,chr(21)=>600,chr(22)=>600,chr(23)=>600,
        chr(24)=>600,chr(25)=>600,chr(26)=>600,chr(27)=>600,chr(28)=>600,chr(29)=>600,chr(30)=>600,chr(31)=>600,
        ' '=>600,'!'=>600,'"'=>600,'#'=>600,'$'=>600,'%'=>600,'&'=>600,'\''=>600,'('=>600,')'=>600,'*'=>600,'+'=>600,
        ','=>600,'-'=>600,'.'=>600,'/'=>600,'0'=>600,'1'=>600,'2'=>600,'3'=>600,'4'=>600,'5'=>600,'6'=>600,'7'=>600,
        '8'=>600,'9'=>600,':'=>600,';'=>600,'<'=>600,'='=>600,'>'=>600,'?'=>600,'@'=>600,'A'=>600,'B'=>600,'C'=>600,
        'D'=>600,'E'=>600,'F'=>600,'G'=>600,'H'=>600,'I'=>600,'J'=>600,'K'=>600,'L'=>600,'M'=>600,'N'=>600,'O'=>600,
        'P'=>600,'Q'=>600,'R'=>600,'S'=>600,'T'=>600,'U'=>600,'V'=>600,'W'=>600,'X'=>600,'Y'=>600,'Z'=>600,'['=>600,
        '\\'=>600,']'=>600,'^'=>600,'_'=>600,'`'=>600,'a'=>600,'b'=>600,'c'=>600,'d'=>600,'e'=>600,'f'=>600,'g'=>600,
        'h'=>600,'i'=>600,'j'=>600,'k'=>600,'l'=>600,'m'=>600,'n'=>600,'o'=>600,'p'=>600,'q'=>600,'r'=>600,'s'=>600,
        't'=>600,'u'=>600,'v'=>600,'w'=>600,'x'=>600,'y'=>600,'z'=>600,'{'=>600,'|'=>600,'}'=>600,'~'=>600,
        chr(127)=>600
    )),
    'helvetica' => array('i' => 2, 'type' => 'Core', 'name' => 'Helvetica', 'up' => -100, 'ut' => 50, 'cw' => array(
        chr(0)=>278,chr(1)=>278,chr(2)=>278,chr(3)=>278,chr(4)=>278,chr(5)=>278,chr(6)=>278,chr(7)=>278,
        chr(8)=>278,chr(9)=>278,chr(10)=>278,chr(11)=>278,chr(12)=>278,chr(13)=>278,chr(14)=>278,chr(15)=>278,
        chr(16)=>278,chr(17)=>278,chr(18)=>278,chr(19)=>278,chr(20)=>278,chr(21)=>278,chr(22)=>278,chr(23)=>278,
        chr(24)=>278,chr(25)=>278,chr(26)=>278,chr(27)=>278,chr(28)=>278,chr(29)=>278,chr(30)=>278,chr(31)=>278,
        ' '=>278,'!'=>278,'"'=>355,'#'=>556,'$'=>556,'%'=>889,'&'=>667,'\''=>191,'('=>333,')'=>333,'*'=>333,'+'=>584,
        ','=>278,'-'=>333,'.'=>278,'/'=>278,'0'=>556,'1'=>556,'2'=>556,'3'=>556,'4'=>556,'5'=>556,'6'=>556,'7'=>556,
        '8'=>556,'9'=>556,':'=>278,';'=>278,'<'=>584,'='=>584,'>'=>584,'?'=>556,'@'=>1015,'A'=>667,'B'=>667,'C'=>722,
        'D'=>722,'E'=>667,'F'=>611,'G'=>778,'H'=>722,'I'=>278,'J'=>500,'K'=>667,'L'=>556,'M'=>833,'N'=>722,'O'=>778,
        'P'=>667,'Q'=>778,'R'=>722,'S'=>667,'T'=>611,'U'=>722,'V'=>667,'W'=>944,'X'=>667,'Y'=>667,'Z'=>611,'['=>278,
        '\\'=>278,']'=>278,'^'=>469,'_'=>556,'`'=>333,'a'=>556,'b'=>556,'c'=>500,'d'=>556,'e'=>556,'f'=>278,'g'=>556,
        'h'=>556,'i'=>222,'j'=>222,'k'=>500,'l'=>222,'m'=>833,'n'=>556,'o'=>556,'p'=>556,'q'=>556,'r'=>333,'s'=>500,
        't'=>278,'u'=>556,'v'=>500,'w'=>722,'x'=>500,'y'=>500,'z'=>500,'{'=>334,'|'=>278,'}'=>334,'~'=>584,
        chr(127)=>278
    )),
    'times' => array('i' => 3, 'type' => 'Core', 'name' => 'Times-Roman', 'up' => -100, 'ut' => 50, 'cw' => array(
        chr(0)=>250,chr(1)=>250,chr(2)=>250,chr(3)=>250,chr(4)=>250,chr(5)=>250,chr(6)=>250,chr(7)=>250,
        chr(8)=>250,chr(9)=>250,chr(10)=>250,chr(11)=>250,chr(12)=>250,chr(13)=>250,chr(14)=>250,chr(15)=>250,
        chr(16)=>250,chr(17)=>250,chr(18)=>250,chr(19)=>250,chr(20)=>250,chr(21)=>250,chr(22)=>250,chr(23)=>250,
        chr(24)=>250,chr(25)=>250,chr(26)=>250,chr(27)=>250,chr(28)=>250,chr(29)=>250,chr(30)=>250,chr(31)=>250,
        ' '=>250,'!'=>333,'"'=>408,'#'=>500,'$'=>500,'%'=>833,'&'=>778,'\''=>278,'('=>333,')'=>333,'*'=>500,'+'=>500,
        ','=>250,'-'=>333,'.'=>250,'/'=>278,'0'=>500,'1'=>500,'2'=>500,'3'=>500,'4'=>500,'5'=>500,'6'=>500,'7'=>500,
        '8'=>500,'9'=>500,':'=>278,';'=>278,'<'=>500,'='=>500,'>'=>500,'?'=>444,'@'=>921,'A'=>722,'B'=>667,'C'=>667,
        'D'=>722,'E'=>611,'F'=>556,'G'=>722,'H'=>722,'I'=>333,'J'=>389,'K'=>722,'L'=>611,'M'=>889,'N'=>722,'O'=>722,
        'P'=>611,'Q'=>722,'R'=>667,'S'=>556,'T'=>611,'U'=>722,'V'=>722,'W'=>944,'X'=>722,'Y'=>722,'Z'=>611,'['=>333,
        '\\'=>278,']'=>333,'^'=>469,'_'=>500,'`'=>333,'a'=>444,'b'=>500,'c'=>444,'d'=>500,'e'=>444,'f'=>278,'g'=>500,
        'h'=>500,'i'=>278,'j'=>278,'k'=>500,'l'=>278,'m'=>778,'n'=>500,'o'=>500,'p'=>500,'q'=>500,'r'=>389,'s'=>389,
        't'=>278,'u'=>500,'v'=>444,'w'=>722,'x'=>500,'y'=>500,'z'=>444,'{'=>389,'|'=>278,'}'=>389,'~'=>500,
        chr(127)=>278
    ))
);
