# Restaurant365°

Restaurant365° est une plateforme Laravel en français pour piloter les stocks d'un restaurant. Elle couvre l'authentification et les rôles, les ingrédients, les lots et DLC, les recettes, les ventes manuelles ou CSV, la déduction automatique des ingrédients, les pertes, les inventaires, les alertes, les rapports et l'estimation simple des besoins.

## Prérequis

- PHP 8.2 ou supérieur avec `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` et `xml`
- Composer 2
- MySQL 8 ou MariaDB 10.6+
- Un terminal PowerShell, CMD ou Bash

Sous Windows, XAMPP convient : démarrez Apache et MySQL depuis le panneau XAMPP. Le serveur intégré Laravel utilisé ci-dessous remplace Apache pour le test local, donc seul MySQL doit obligatoirement être démarré.

## Installation pas à pas

1. Ouvrez un terminal dans le dossier `restaurant-manager`.

2. Installez les dépendances PHP :

   ```bash
   composer install
   ```

3. Créez le fichier d'environnement :

   PowerShell :

   ```powershell
   Copy-Item .env.example .env
   ```

   CMD :

   ```cmd
   copy .env.example .env
   ```

4. Générez la clé de l'application :

   ```bash
   php artisan key:generate
   ```

5. Dans phpMyAdmin (`http://localhost/phpmyadmin`) ou dans MySQL, créez une base vide nommée `restaurant_manager` avec l'encodage `utf8mb4_unicode_ci`.

6. Vérifiez la connexion dans `.env` :

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=restaurant_manager
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Si votre compte MySQL a un mot de passe, renseignez-le dans `DB_PASSWORD`.

7. Créez les tables et les données de démonstration :

   ```bash
   php artisan migrate --seed
   ```

8. Démarrez l'application :

   ```bash
   php artisan serve
   ```

9. Ouvrez `http://127.0.0.1:8000` dans votre navigateur.

## Comptes de démonstration

| Profil | E-mail | Mot de passe |
|---|---|---|
| Gérant | `manager@stockpilot.test` | `password` |
| Responsable de stock | `stock@stockpilot.test` | `password` |

Le gérant peut configurer les ingrédients et recettes et consulter les rapports. Le responsable de stock peut enregistrer les livraisons, ventes, pertes et inventaires.

Après connexion, cliquez directement sur votre nom en bas du menu pour ouvrir **Mon profil** et modifier votre nom, votre adresse e-mail ou votre mot de passe. Le bouton **Se déconnecter** est disponible dans le menu et sur la page du profil. Le bouton lune/soleil en haut à droite active le mode sombre ou clair et mémorise votre choix dans ce navigateur.

## Tester le projet

Les tests utilisent une base SQLite temporaire en mémoire et ne modifient pas MySQL :

```bash
php artisan test
```

Pour repartir de zéro avec les données de démonstration :

```bash
php artisan migrate:fresh --seed
```

Attention : cette dernière commande supprime toutes les données de la base configurée dans `.env`.

## Scénario de vérification conseillé

1. Connectez-vous comme gérant et ouvrez **Ingrédients**.
2. Vérifiez que Tomate est en état critique à `3 kg` pour un seuil de `5 kg`, et Farine à la limite `10 kg` pour un seuil de `10 kg`.
3. Ouvrez **Livraisons et lots**, ajoutez `5 kg` de tomates et confirmez que l'alerte est résolue.
4. Ouvrez **Recettes** et consultez la composition du Tajine poulet citron.
5. Ouvrez **Ventes**, enregistrez deux tajines, puis vérifiez la diminution du poulet, de la tomate, de l'oignon, de la carotte et de l'huile.
6. Déclarez une perte dans **Incidents et pertes** et vérifiez le mouvement correspondant sur le tableau de bord.
7. Créez un **Inventaire**, saisissez les quantités physiques, contrôlez les écarts puis validez l'ajustement.
8. Consultez **Rapports et prévisions** avec le compte gérant.

## Import CSV des ventes

Le séparateur est le point-virgule et le nom du plat doit correspondre exactement à une recette active :

```csv
reference;date;plat;quantite
VTE-2001;2026-12-01 12:30:00;Tajine poulet citron;2
VTE-2001;2026-12-01 12:30:00;Couscous légumes;1
```

Une référence déjà présente annule l'import complet afin d'empêcher le double enregistrement. Une vente est également refusée si elle ferait passer un ingrédient sous zéro.

## Commande utile pour les alertes

Les alertes sont recalculées lors de l'ouverture du tableau de bord et du centre d'alertes. Elles peuvent aussi être actualisées manuellement :

```bash
php artisan restaurant:check-alerts
```

## Dépannage rapide

- `could not find driver` : activez `extension=pdo_mysql` dans le `php.ini` utilisé par le terminal, puis redémarrez le terminal.
- `Connection refused` : démarrez MySQL dans XAMPP et vérifiez le port 3306.
- `Access denied for user` : corrigez `DB_USERNAME` et `DB_PASSWORD` dans `.env`, puis lancez `php artisan config:clear`.
- Page sans style : vérifiez que l'application est ouverte via `php artisan serve`, pas en ouvrant directement un fichier Blade.
- Port 8000 occupé : utilisez `php artisan serve --port=8080`, puis ouvrez `http://127.0.0.1:8080`.

## Architecture

- `app/Http/Controllers` : actions web et validations
- `app/Services/StockService.php` : règles critiques de stock, FIFO, mouvements et alertes
- `app/Models` : modèle de données Eloquent
- `database/migrations` : schéma MySQL complet
- `database/seeders` : comptes et données de démonstration
- `resources/views` : interface Blade responsive
- `public/assets` : CSS et JavaScript sans compilation front-end
- `tests/Feature` : authentification, seuils d'alerte, déduction des ventes et protection contre le stock négatif
