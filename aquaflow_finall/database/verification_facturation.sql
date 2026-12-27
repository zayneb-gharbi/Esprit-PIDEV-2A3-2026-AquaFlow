-- Controles MySQL en lecture seule apres les essais manuels.
-- Selectionner la meme base que celle du site V8 dans phpMyAdmin avant execution.

-- Les trois tables doivent etre presentes et utiliser InnoDB.
SELECT table_name, engine
FROM information_schema.tables
WHERE table_schema = DATABASE()
  AND table_name IN ('utilisateur', 'facture', 'ligne_facture')
ORDER BY table_name;

-- ZERO ligne attendue : le total de chaque facture correspond a ses lignes.
SELECT f.id_facture, f.reference, f.montant_total,
       COALESCE(SUM(l.montant_ligne), 0) AS somme_lignes
FROM facture f
LEFT JOIN ligne_facture l ON l.id_facture = f.id_facture
GROUP BY f.id_facture, f.reference, f.montant_total
HAVING f.montant_total <> COALESCE(SUM(l.montant_ligne), 0);

-- ZERO ligne attendue : chaque facture appartient a un citoyen.
SELECT f.id_facture, f.reference, u.id_user, u.role
FROM facture f
INNER JOIN utilisateur u ON u.id_user = f.id_user
WHERE u.role <> 'C';

-- ZERO ligne attendue : chaque ligne utilise le bon arrondi au millime.
SELECT id_ligne, id_facture, quantite, prix_unitaire, montant_ligne
FROM ligne_facture
WHERE montant_ligne <> ROUND(quantite * prix_unitaire, 3)
   OR quantite <= 0 OR prix_unitaire < 0 OR montant_ligne < 0;

-- ZERO ligne attendue : le montant recu est compris entre zero et le total.
SELECT id_facture, reference, montant_total, montant_regle
FROM facture
WHERE montant_regle < 0 OR montant_regle > montant_total;

-- Apercu des factures et de leurs destinataires, sans mot de passe ni secret.
SELECT f.reference, u.nom, u.prenom, f.statut,
       f.montant_total, f.montant_regle
FROM facture f
INNER JOIN utilisateur u ON u.id_user = f.id_user
ORDER BY f.id_facture;
