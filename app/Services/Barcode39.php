<?php

namespace App\Services;

use InvalidArgumentException;

class Barcode39
{
    /**
     * Code 128 module widths, including Start B (104) and Stop (106).
     *
     * The service name is kept for backward-compatible dependency injection;
     * generated "barcode" labels now use the denser Code 128B symbology.
     */
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    public function svg(string $value, int $height = 58): string
    {
        $codes = [104];
        foreach (str_split($value) as $char) {
            $ascii = ord($char);
            if ($ascii < 32 || $ascii > 126) {
                throw new InvalidArgumentException(__('ui.serial_tools.unsupported_barcode_character', ['char' => $char]));
            }
            $codes[] = $ascii - 32;
        }

        $checksum = 104;
        foreach (array_slice($codes, 1) as $position => $code) {
            $checksum += $code * ($position + 1);
        }
        $codes[] = $checksum % 103;
        $codes[] = 106;

        $x = 10;
        $rects = '';
        foreach ($codes as $code) {
            foreach (str_split(self::PATTERNS[$code]) as $index => $width) {
                if ($index % 2 === 0) {
                    $rects .= '<rect x="'.$x.'" y="2" width="'.$width.'" height="'.$height.'"/>';
                }
                $x += (int) $width;
            }
        }

        $width = $x + 10;
        $title = htmlspecialchars('Code 128: '.$value, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svgHeight = $height + 4;

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$svgHeight.'" viewBox="0 0 '.$width.' '.$svgHeight.'" preserveAspectRatio="xMidYMid meet" role="img" aria-label="'.$title.'" shape-rendering="crispEdges"><title>'.$title.'</title><rect width="'.$width.'" height="'.$svgHeight.'" fill="#fff"/><g fill="#000">'.$rects.'</g></svg>';
    }
}
