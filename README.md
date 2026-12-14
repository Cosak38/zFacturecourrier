# zFacturecourrier — Factures par courrier postal pour Dolibarr

**Éditeur : DIPPO (https://dippo.fr)** — Auteur : David GLANTERNIK
**Version :** 1.0.0 — **Licence :** GNU GPL v3
**Compatibilité :** Dolibarr 22.0, 23.0, 24.0+ (PHP 8.0+)

## En deux mots

Pour les clients qui veulent leurs factures **par courrier postal** :

- une case **« Facture par courrier »** sur la fiche tiers
- des **alertes** : bandeau sur la facture + badge dans la liste des factures
- un bouton **« Facture courrier (PDF) »** après validation → un **PDF prêt à poster** : lettre d'envoi + facture fusionnée (+ enveloppe à fenêtre en option)
- la facture est **marquée** une fois le PDF généré (plus rien ne se perd)

## Cycle de vie d'une facture courrier

```
Fiche tiers : ☑ Facture par courrier
        │
Facture créée → bandeau d'alerte ⚠ + badge 📮 dans la liste
        │
Facture validée → bouton « Facture courrier (PDF) »
        │
Un clic → FA240123_courrier.pdf
        │        (lettre + facture + enveloppe)
Facture marquée ✅ « PDF courrier généré le … »
```

## Installation

1. Téléchargez l'archive (bouton *Code → Download ZIP*)
2. **Configuration → Modules/Applications → Déployer/installer une app externe** → importez le zip
3. Activez **zFacturecourrier** → la configuration crée automatiquement les champs complémentaires (tiers + factures)
4. Dans la configuration : corps de lettre, fusion, enveloppe

## Utilisation

1. **Fiche tiers** → onglet « Champs complémentaires » (ou fin de fiche) → cochez **« Facture par courrier »**
2. Créez et validez la facture du client : le **bandeau d'alerte** rappelle l'envoi postal, et la **liste des factures** affiche un badge
3. Après validation, cliquez sur **« Facture courrier (PDF) »** : le PDF `REF_courrier.pdf` est généré (lettre + facture) et la facture est marquée

## Configuration

| Réglage | Détail |
|---|---|
| **Fusionner la facture** | Le PDF courrier contient la lettre puis la facture (recommandé). Sinon, lettre seule. |
| **Page enveloppe** | Dernière page avec l'adresse client positionnée pour **enveloppe à fenêtre** (C4/C5) |
| **Corps de lettre** | Entièrement personnalisable, avec variables `{REF}`, `{DATE}`, `{CLIENT}`, `{TOTAL_HT}`, `{TOTAL_TTC}`, `{SOCIETE}` |

Le PDF de la facture elle-même utilise le modèle standard configuré dans Dolibarr (Sponge recommandé) — rien à changer.

## Technique (pour les intégrateurs)

- Aucune table créée : uniquement 3 **champs complémentaires** (`zfc_courrier` sur tiers, `zfc_courrierpdf` + `zfc_courrierdate` sur factures), créés/détruits à l'activation/désactivation
- Hooks utilisés : `invoicecard` (bandeau, bouton, action), `invoicelist` (colonne badge)
- La fusion PDF utilise le même mécanisme que la fonction native « fusion produit » des modèles Dolibarr (import de pages TCPDI)
- Corps de lettre stocké dans `documents/zfacturecourrier/corps_lettre.txt` (éditable depuis la configuration)

## Feuille de route

- [x] 1.0.0 — Marquage tiers, alertes (fiche + liste), bouton PDF courrier (lettre + facture fusionnée), enveloppe en option, marquage des factures
- [ ] 1.1.0 — Masquer/avertir sur l'envoi par e-mail pour les clients courrier, historique des envois, format enveloppe configurable

## Licence

GNU GPL v3 — module offert à la communauté Dolibarr.
