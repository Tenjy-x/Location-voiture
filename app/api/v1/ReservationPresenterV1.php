<?php
namespace app\api\v1;

// La v1 renvoie la ligne telle que la base la donne
class ReservationPresenterV1
{
    public static function presenter(array $r): array
    {
        return $r;
    }
}