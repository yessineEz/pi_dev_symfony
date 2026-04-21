# 🔐 Fonctionnalité "Mot de Passe Oublié" - Documentation

## ✅ Implémentation Complète

La fonctionnalité de réinitialisation de mot de passe a été entièrement mise en place avec les éléments suivants :

### 📁 Fichiers Créés

#### Controllers
- **`src/Controller/ResetPasswordController.php`** - Contrôleur principal avec 3 routes :
  - `GET/POST /reset-password` - Formulaire de demande de réinitialisation
  - `GET /reset-password/check-email` - Page de confirmation après soumission
  - `GET/POST /reset-password/reset/{token}` - Formulaire de nouveau mot de passe

#### Forms
- **`src/Form/ResetPasswordRequestFormType.php`** - Formulaire pour entrer l'email
- **`src/Form/ChangePasswordFormType.php`** - Formulaire pour le nouveau mot de passe (champs répétés pour confirmation)

#### Entities & Repositories
- **`src/Entity/ResetPasswordRequest.php`** - Entité pour stocker les demandes de réinitialisation
- **`src/Repository/ResetPasswordRequestRepository.php`** - Repository correspondant

#### Templates Twig
- **`templates/reset_password/request.html.twig`** - Formulaire "Mot de passe oublié"
- **`templates/reset_password/check_email.html.twig`** - Confirmation d'envoi avec lien de test en dev
- **`templates/reset_password/reset.html.twig`** - Formulaire de nouveau mot de passe
- **`templates/reset_password/email.html.twig`** - Email de réinitialisation

#### Configuration
- **`config/packages/reset_password.yaml`** - Configuration du bundle
- **`migrations/Version20260421000000.php`** - Migration pour la table `reset_password_request`
- **`templates/login/index.html.twig`** - Mise à jour avec lien "Mot de passe oublié"

## 🚀 Comment Utiliser

### 1. Exécuter la Migration
```bash
php bin/console doctrine:migrations:migrate
```

### 2. Tester en Développement
1. Allez sur `/login`
2. Cliquez sur le lien "Mot de passe oublié ?"
3. Entrez l'email d'un utilisateur existant
4. Sur la page de confirmation (en mode dev), le lien de réinitialisation s'affiche directement
5. Cliquez sur le lien pour accéder au formulaire de nouveau mot de passe
6. Entrez le nouveau mot de passe (min 8 caractères) et confirmez
7. Vous serez redirigé vers la page de connexion

### 3. Configuration en Production
En production, modifiez le fichier `.env` avec vos paramètres SMTP :
```
MAILER_DSN=smtp://user:password@smtp.example.com:587?encryption=tls
MAILER_FROM=noreply@example.com
```

## 🔒 Sécurité

- ✅ Les tokens de réinitialisation sont sécurisés et expirent après un délai configurable
- ✅ Les tokens sont utilisables qu'une seule fois
- ✅ Le mot de passe doit respecter les critères de force (PasswordStrength validator)
- ✅ Le mot de passe n'est pas envoyé par email, seulement un lien sécurisé
- ✅ Les deux champs de mot de passe doivent correspondre (RepeatedType)
- ✅ Pas d'exposition d'informations : le message est le même si l'email existe ou non

## 🔌 Routes Disponibles

| Route | Méthode | Description |
|-------|---------|-------------|
| `/reset-password` | GET/POST | Demande de réinitialisation |
| `/reset-password/check-email` | GET | Vérification de l'email |
| `/reset-password/reset/{token}` | GET/POST | Réinitialisation du mot de passe |

## 📧 Contenu de l'Email

L'email envoyé contient :
- Un lien de réinitialisation cliquable
- L'heure d'expiration du lien
- Un message amical en français

## 🛠️ Personnalisations Possibles

### Modifier le délai d'expiration du token
Dans `config/packages/reset_password.yaml` :
```yaml
symfonycasts_reset_password:
    request_password_repository: App\Repository\ResetPasswordRequestRepository
    lifetime: 3600  # 1 heure (en secondes)
```

### Modifier le critère minimum de longueur du mot de passe
Dans `src/Form/ChangePasswordFormType.php`, ligne 28 :
```php
new Length(
    min: 12,  // Changez cette valeur
    minMessage: 'Votre mot de passe doit contenir au moins {{ limit }} caractères',
)
```

## ✨ Bundle Utilisé
- **`symfonycasts/reset-password-bundle`** v1.25+ : Gère la logique de réinitialisation

## 📝 Notes
- L'email de demande contient un token sécurisé stocké en base de données
- Un nouvel utilisateur ne peut pas créer plusieurs demandes de réinitialisation simultanément
- Le token est automatiquement supprimé après la réinitialisation réussie
