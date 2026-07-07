<?php
namespace App\Services;
use InvalidArgumentException;
class Barcode39
{
    private array $map=['0'=>'nnnwwnwnn','1'=>'wnnwnnnnw','2'=>'nnwwnnnnw','3'=>'wnwwnnnnn','4'=>'nnnwwnnnw','5'=>'wnnwwnnnn','6'=>'nnwwwnnnn','7'=>'nnnwnnwnw','8'=>'wnnwnnwnn','9'=>'nnwwnnwnn','A'=>'wnnnnwnnw','B'=>'nnwnnwnnw','C'=>'wnwnnwnnn','D'=>'nnnnwwnnw','E'=>'wnnnwwnnn','F'=>'nnwnwwnnn','G'=>'nnnnnwwnw','H'=>'wnnnnwwnn','I'=>'nnwnnwwnn','J'=>'nnnnwwwnn','K'=>'wnnnnnnww','L'=>'nnwnnnnww','M'=>'wnwnnnnwn','N'=>'nnnnwnnww','O'=>'wnnnwnnwn','P'=>'nnwnwnnwn','Q'=>'nnnnnnwww','R'=>'wnnnnnwwn','S'=>'nnwnnnwwn','T'=>'nnnnwnwwn','U'=>'wwnnnnnnw','V'=>'nwwnnnnnw','W'=>'wwwnnnnnn','X'=>'nwnnwnnnw','Y'=>'wwnnwnnnn','Z'=>'nwwnwnnnn','-'=>'nwnnnnwnw','.'=>'wwnnnnwnn',' '=>'nwwnnnwnn','*'=>'nwnnwnwnn'];
    public function svg(string $value,int $height=58): string
    {
        $value='*'.strtoupper($value).'*';$x=6;$rects='';
        foreach(str_split($value) as $char){if(!isset($this->map[$char]))throw new InvalidArgumentException(__('ui.serial_tools.unsupported_barcode_character', ['char' => $char]));foreach(str_split($this->map[$char]) as $i=>$width){$w=$width==='w'?3:1;if($i%2===0)$rects.="<rect x=\"{$x}\" y=\"2\" width=\"{$w}\" height=\"{$height}\"/>";$x+=$w;}$x+=1;}
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.($x+6).' '.($height+4).'" role="img"><g fill="#000">'.$rects.'</g></svg>';
    }
}
