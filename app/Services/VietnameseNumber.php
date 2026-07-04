<?php

namespace App\Services;

class VietnameseNumber
{
    private array $digits = ['không','một','hai','ba','bốn','năm','sáu','bảy','tám','chín'];

    public function words(int $number): string
    {
        if ($number === 0) return 'Không đồng';
        $groups=[]; while($number>0){$groups[]=$number%1000;$number=intdiv($number,1000);}
        $units=['',' nghìn',' triệu',' tỷ',' nghìn tỷ',' triệu tỷ']; $parts=[];
        for($i=count($groups)-1;$i>=0;$i--) if($groups[$i]>0) $parts[]=$this->group($groups[$i],$i<count($groups)-1).($units[$i]??'');
        return ucfirst(trim(implode(' ',$parts))).' đồng';
    }

    private function group(int $n,bool $full): string
    {
        $hundreds=intdiv($n,100);$tens=intdiv($n%100,10);$ones=$n%10;$out=[];
        if($hundreds>0||$full){$out[]=$this->digits[$hundreds].' trăm';if($tens===0&&$ones>0)$out[]='lẻ';}
        if($tens>1)$out[]=$this->digits[$tens].' mươi'; elseif($tens===1)$out[]='mười';
        if($ones>0){$word=$this->digits[$ones];if($ones===1&&$tens>1)$word='mốt';elseif($ones===5&&$tens>0)$word='lăm';$out[]=$word;}
        return implode(' ',$out);
    }
}
