<?php

require_once(dirname(__DIR__).'/app/core/database.php');

function getMoyenneClasse(int $classeId, int $matiereclasseId, int $periodeId, int $anneeId): float
{
    $db = connexionDB();

    $sql = "SELECT ROUND(AVG(moyenneEleve), 2) AS moyenneClasse
            FROM (
                SELECT i.eleve_id, AVG(ev.note) AS moyenneEleve
                FROM inscriptions i
                INNER JOIN evaluations ev ON ev.inscription_id = i.id
                WHERE i.classe_id = :classe_id
                  AND i.anneescolaire_id = :annee_id
                  AND ev.matiereclasse_id = :matiereclasse_id
                  AND ev.periode_id = :periode_id
                GROUP BY i.eleve_id
            ) ";

    $resultat = executeQuery($db, $sql, [
        'classe_id'        => $classeId,
        'annee_id'         => $anneeId,
        'matiereclasse_id' => $matiereclasseId,
        'periode_id'       => $periodeId,
    ], true);

    $db = null;

    return (float) ($resultat['moyenneclasse'] ?? 0);
}

function getElevesAvecNotes():array
{
    $db = connexionDB();
    $sql = "
     SELECT 
    e.id AS eleve_id,
    e.nomcomplet,
    e.matricule,
    MAX(CASE WHEN ev.type = 'Devoir1' THEN ev.note END) AS devoir1,
    MAX(CASE WHEN ev.type = 'Devoir2' THEN ev.note END) AS devoir2,
    MAX(CASE WHEN ev.type = 'Composition' THEN ev.note END) AS composition,
    ROUND((
        COALESCE(MAX(CASE WHEN ev.type = 'Devoir1' THEN ev.note END), 0) +
        COALESCE(MAX(CASE WHEN ev.type = 'Devoir2' THEN ev.note END), 0) +
        COALESCE(MAX(CASE WHEN ev.type = 'Composition' THEN ev.note END), 0)
    ) / 3.0, 2) AS moyenne,
    CASE 
        WHEN (
            COALESCE(MAX(CASE WHEN ev.type = 'Devoir1' THEN ev.note END), 0) +
            COALESCE(MAX(CASE WHEN ev.type = 'Devoir2' THEN ev.note END), 0) +
            COALESCE(MAX(CASE WHEN ev.type = 'Composition' THEN ev.note END), 0)
        ) / 3.0 >= 16 THEN 'Très bien'
        WHEN (
            COALESCE(MAX(CASE WHEN ev.type = 'Devoir1' THEN ev.note END), 0) +
            COALESCE(MAX(CASE WHEN ev.type = 'Devoir2' THEN ev.note END), 0) +
            COALESCE(MAX(CASE WHEN ev.type = 'Composition' THEN ev.note END), 0)
        ) / 3.0 >= 14 THEN 'Bien'
        WHEN (
            COALESCE(MAX(CASE WHEN ev.type = 'Devoir1' THEN ev.note END), 0) +
            COALESCE(MAX(CASE WHEN ev.type = 'Devoir2' THEN ev.note END), 0) +
            COALESCE(MAX(CASE WHEN ev.type = 'Composition' THEN ev.note END), 0)
        ) / 3.0 >= 12 THEN 'Assez bien'
        WHEN (
            COALESCE(MAX(CASE WHEN ev.type = 'Devoir1' THEN ev.note END), 0) +
            COALESCE(MAX(CASE WHEN ev.type = 'Devoir2' THEN ev.note END), 0) +
            COALESCE(MAX(CASE WHEN ev.type = 'Composition' THEN ev.note END), 0)
        ) / 3.0 >= 10 THEN 'Passable'
        ELSE 'Insuffisant'
    END AS appreciation
FROM inscriptions i
INNER JOIN eleves e ON e.id = i.eleve_id
LEFT JOIN evaluations ev ON ev.inscription_id = i.id 
                         AND ev.matiereclasse_id = :matiereclasse_id
                         AND ev.periode_id = :periode_id
WHERE i.classe_id = :classe_id
  AND i.anneescolaire_id = :annnescolaire_id
GROUP BY e.id, e.nomComplet, e.matricule
ORDER BY e.nomComplet " ;

   $eleves = executeQuery($db, $sql, [
        'classe_id'        => $classeId,
        'annee_id'         => $anneeId,
        'matiereclasse_id' => $matiereclasseId,
        'periode_id'       => $periodeId,
    ], false);

    $db = null;

    return $eleves;
}

function saveNotes(array $donnees): array
{
    $db = connexionDB();
    $db->beginTransaction();

    try {
        $sqlUpsert = "INSERT INTO evaluations (inscription_id, matiereclasse_id, utilisateur_id, periode_id, type, note)
                       VALUES (:inscription_id, :matiereclasse_id, :utilisateur_id, :periode_id, :type, :note)
                       ON CONFLICT (inscription_id, matiereclasse_id, periode_id, type)
                       DO UPDATE SET note = EXCLUDED.note, utilisateur_id = EXCLUDED.utilisateur_id";

        foreach ($donnees['eleves'] as $eleve) {
            foreach (['Devoir1', 'Devoir2', 'Composition'] as $type) {

                if (!isset($eleve['notes'][$type]) || $eleve['notes'][$type] === '') {
                    continue;
                }

                executeUpdate($db, $sqlUpsert, [
                    'inscription_id'   => $eleve['inscription_id'],
                    'matiereclasse_id' => $donnees['matiereclasse_id'],
                    'utilisateur_id'   => $donnees['utilisateur_id'],
                    'periode_id'       => $donnees['periode_id'],
                    'type'             => $type,
                    'note'             => $eleve['notes'][$type],
                ]);
            }
        }

        $db->commit();
        return ['succes' => true];

    } catch (Exception $e) {
        $db->rollBack();
        return ['succes' => false, 'erreur' => $e->getMessage()];
    }
}

function enregistrerNotes(array $donnees): array
{
    $db= connexionDB();
    $db->beginTransaction();

    try {
        $sqlDelete = "DELETE FROM evaluations 
                       WHERE inscription_id = :inscription_id
                         AND matiereclasse_id = :matiereclasse_id
                         AND periode_id = :periode_id";

        $sqlInsert = "INSERT INTO evaluations (inscription_id, matiereclasse_id, utilisateur_id, periode_id, type, note)
                       VALUES (:inscription_id, :matiereclasse_id, :utilisateur_id, :periode_id, :type, :note)";

        foreach ($donnees['eleves'] as $eleve) {

            executeUpdate($pdo, $sqlDelete, [
                'inscription_id'   => $eleve['inscription_id'],
                'matiereclasse_id' => $donnees['matiereclasse_id'],
                'periode_id'       => $donnees['periode_id'],
            ]);

            foreach (['Devoir1', 'Devoir2', 'Composition'] as $type) {

                if (!isset($eleve['notes'][$type]) || $eleve['notes'][$type] === '') {
                    continue;
                }

                executeUpdate($pdo, $sqlInsert, [
                    'inscription_id'   => $eleve['inscription_id'],
                    'matiereclasse_id' => $donnees['matiereclasse_id'],
                    'utilisateur_id'   => $donnees['utilisateur_id'],
                    'periode_id'       => $donnees['periode_id'],
                    'type'             => $type,
                    'note'             => $eleve['notes'][$type],
                ]);
            }
        }

        $db->commit();
        return ['succes' => true];

    } catch (Exception $e) {
        $db->rollBack();
        return ['succes' => false, 'erreur' => $e->getMessage()];
    }
}

function enregistrerNotes2(array $donnees): array
{
    $db = connexionDB();
    $db->beginTransaction();

    try {
        $sqlUpsert = "INSERT INTO evaluations (inscription_id, matiereclasse_id, utilisateur_id, periode_id, type, note)
                       VALUES (:inscription_id, :matiereclasse_id, :utilisateur_id, :periode_id, :type, :note)
                       ON CONFLICT (inscription_id, matiereclasse_id, periode_id, type)
                       DO UPDATE SET note = EXCLUDED.note, utilisateur_id = EXCLUDED.utilisateur_id";

        foreach ($donnees['eleves'] as $eleve) {
            foreach (['Devoir1', 'Devoir2', 'Composition'] as $type) {

                if (!isset($eleve['notes'][$type]) || $eleve['notes'][$type] === '') {
                    continue;
                }

                executeUpdate($pdo, $sqlUpsert, [
                    'inscription_id'   => $eleve['inscription_id'],
                    'matiereclasse_id' => $donnees['matiereclasse_id'],
                    'utilisateur_id'   => $donnees['utilisateur_id'],
                    'periode_id'       => $donnees['periode_id'],
                    'type'             => $type,
                    'note'             => $eleve['notes'][$type],
                ]);
            }
        }

        $db->commit();
        return ['succes' => true];

    } catch (Exception $e) {
        $db->rollBack();
        return ['succes' => false, 'erreur' => $e->getMessage()];
    }
}