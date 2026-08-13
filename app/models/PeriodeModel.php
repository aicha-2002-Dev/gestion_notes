<?php

require_once(dirname(__DIR__).'/app/core/database.php');

function getAllPeriodes():array
{
     $db = connexionDB();
    $sql = 'select id,nom from periodes
            ORDER BY nom';

    $periodes = query($db,$sql,false);
    $db = null;

    return $periodes;
}
