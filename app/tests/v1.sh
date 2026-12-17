#!/bin/bash
BASE=http://localhost:8000/api/v1
JSON="Content-Type: application/json"

# Lecture
curl -s $BASE/reservations               > /tmp/v1_liste.json
curl -s $BASE/reservations/1             > /tmp/v1_une.json

# 404
curl -s $BASE/reservations/99999         > /tmp/v1_absente.json
curl -s $BASE/inconnu                    > /tmp/v1_route_inconnue.json

# Validation (400)
curl -s -X POST $BASE/reservations -H "$JSON" -d 'pas du json'   > /tmp/v1_json_invalide.json
curl -s -X POST $BASE/reservations -H "$JSON" -d '{"motif":""}'  > /tmp/v1_validation.json