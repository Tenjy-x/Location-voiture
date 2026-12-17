#!/bin/bash
BASE=http://localhost:8000/api/v2
JSON="Content-Type: application/json"

# Liste : enveloppe data + meta
curl -s "$BASE/reservations"                              > /tmp/v2_liste.json

# Pagination + filtre
curl -s "$BASE/reservations?statut=annulee&limite=2"        > /tmp/v2_annulees_page1.json
curl -s "$BASE/reservations?statut=annulee&limite=2&page=3" > /tmp/v2_annulees_page3.json

# Un élément (montant en objet, date_demande)
curl -s $BASE/reservations/1                              > /tmp/v2_une.json

# Erreurs au format v2
curl -s "$BASE/reservations?statut=payee"                 > /tmp/v2_statut_inconnu.json
curl -s $BASE/reservations/99999                          > /tmp/v2_absente.json
curl -s -X POST $BASE/reservations -H "$JSON" -d 'pas du json'  > /tmp/v2_json_invalide.json
curl -s -X POST $BASE/reservations -H "$JSON" -d '{}'           > /tmp/v2_validation.json
