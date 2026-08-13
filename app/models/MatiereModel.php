<?php

require_once(dirname(__DIR__).'/app/core/database.php');

function getMatiereByClasse(int $classeId):array
{

    $db = connexionDB();

    $sql = "SELECT mc.id AS matiereclasse_id, m.nom
            FROM matiereclasses mc
            INNER JOIN matieres m ON m.id = mc.matiere_id
            WHERE mc.classe_id = :classe_id
            ORDER BY m.nom";

    $stmt = $bd->prepare($sql);
    $stmt->execute(['classe_id' => $classeId]);
    $matieres = $stmt->fetchAll();

    $db = null;

    return $matieres;
}


