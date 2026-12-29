# Sécurité MVP — AfricaScout

## En place / vérifié
- Accès `/messages` et `/web/conversations*` protégé par `web` + `auth`.
- Contrôle d'appartenance (`403`) sur `show`, `messages.index` et `messages.store` + filtrage `forUser()` sur `index`.
- `sender_id` forcé côté serveur (`$request->user()->id`) et validation `body` (`max:2000`).

## À durcir après lancement (post-MVP)
- **Auth API / Sanctum** : cadrer `statefulApi()` / tokens Sanctum et la politique CORS/CSRF.
- **Rate-limiting** : ajouter un `throttle` dédié sur `/login`, `POST /web/conversations/*/messages` et le polling.
- **Refactor autorisation** : mutualiser `authorizeParticipant()` dans une `ConversationPolicy`.
- **Validation & uploads** : limiter types MIME, taille et stockage des médias/pièces jointes.
- **Paiements (Stripe)** : vérification stricte des signatures de webhooks et idempotence.
- **Hygiène secrets & logs** : vérifier l'absence de `.env`/secrets dans Git et les journaux de mesures.
