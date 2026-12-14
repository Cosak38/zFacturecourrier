# ChangeLog zFacturecourrier

## 1.0.0 (première version)

- Champ « Facture par courrier » sur la fiche tiers (extrafield, créé/détruit à l'activation)
- Bandeau d'alerte sur la fiche facture des clients « courrier » (avec état : à générer / généré le …)
- Colonne badge dans la liste des factures (à générer = orange, généré = vert)
- Bouton « Facture courrier (PDF) » sur les factures validées ou payées
- PDF courrier : lettre d'envoi (en-tête société, adresse client, objet, corps personnalisable avec variables {REF}, {DATE}, {CLIENT}, {TOTAL_HT}, {TOTAL_TTC}, {SOCIETE}) + facture fusionnée dans le même PDF
- Page enveloppe à fenêtre en option
- Marquage automatique de la facture (extrafields) après génération + message avec lien de téléchargement
- Page de configuration : fusion, enveloppe, corps de lettre (stocké dans documents/zfacturecourrier/corps_lettre.txt)
- Langues : français, anglais
