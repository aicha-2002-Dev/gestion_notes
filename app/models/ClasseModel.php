<?php

require_once(dirname(__DIR__).'/core/database.php');

function getClasses():array
{
    $db = connexionDB();
    $sql = 'select id,nom from classes
            ORDER BY nom';

    $classes = query($db,$sql,false);
    $db = null;

    return $classes;
}