<?php

function connexionDB():PDO{

     try {
         $pdo = new PDO(
        "pgsql:host=localhost;dbname=gestion_notes;port=5432",
        "postgres",
        "mypostgres"
         );

       $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
       $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    return $pdo;
     } catch ( Exception $ex) {
    die('Erreur:'.$ex->getMessage());
   }
 
}

function deconnecteDB():PDO{

static $pdo = null;

if($pdo == null){

$pdo = new PDO(
        "pgsql:host=localhost;dbname=gestiondette;port=5432",
        "postgres",
        "mypostgres"
    );

    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
   

}

     return $pdo;
}


function query(PDO $pdo,string $sql, bool $single = true):array{
     $query = $pdo->query($sql);
     $single ? $resultat = $query->fetch():$resultat = $query->fetchAll();
    // var_dump($resultat);
    // die;
    return $resultat;
}

function prepare(PDO $pdo,string $sql, array $datas) {
    $prepare = $pdo->prepare($sql);
    $prepare->execute($datas);
    return $prepare;
}

function executeQuery(PDO $pdo,string $sql, array $datas, bool $single = true) : array {
   $statement= prepare($pdo, $sql,  $datas);
   
    return $single ? $statement->fetch():$statement->fetchAll();
}

function executeUpdate(PDO $pdo, string $sql, array $datas) : int {
    $prepare = $pdo->prepare($sql);
    $prepare ->execute();
    return (str_starts_with(strtoupper($sql), 'INSERT'))  ? $pdo->lastInsertId() : $prepare->rowCount();
}