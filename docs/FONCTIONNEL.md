# ThalesEvents - Spécification fonctionnelle

*Version 1.8.0 — 5 décembre 2026. Ce document reprend la spécification initiale et y intègre les évolutions décidées depuis.*

Le produit est un outil, disponible en SaaS, de création et de gestion d'évènements de type séminaire ou webinar.

Le produit envoie ses mails par un connecteur Exchange intégré. Un Administrateur choisit et configure le mode de connexion depuis l'application : Exchange Web Services, Microsoft Graph ou SMTP. Il peut envoyer un message de test et consulter l'historique des derniers envois. Un mode « journal local », sans envoi réel, sert aux phases de recette.

## Contraintes techniques

Le Produit est développé en PHP et utilise une base MySQL.

## Installation

Le produit est livré avec trois modes d'installation :

- un script d'installation et de lancement pour Linux, qui demande au moins l'URL de base du service et les informations liées à la base MySQL ;
- un script d'installation et de lancement pour macOS. Il demande l'URL de base du service, puis installe et gère lui-même la base MySQL sans poser aucune question à son sujet ;
- un paquet d'installation pour serveur Red Hat Enterprise Linux 9, qui installe tout le nécessaire, base MySQL comprise, y compris sur un serveur sans accès à Internet.

Les deux scripts de poste de travail (Linux et macOS) fonctionnent sans droits « sudo ». Ils permettent de démarrer, d'arrêter et de redémarrer le service et d'en consulter l'état. L'arrêt libère complètement le port utilisé par le service. Relancer un script met à jour une installation existante sans perte de données. Le paquet serveur met en place une sauvegarde quotidienne, avec restauration possible.

## Présentation

En termes de présentation, le site Web correspondant est très lisible, intuitif et conforme au mieux aux fontes, couleurs et présentations de www.thalesgroup.com. Le bandeau de chaque page affiche le logo Thales.

Le produit a son propre logo : une page de calendrier cochée, en bleu nuit et turquoise. Il sert d'icône du site dans les onglets du navigateur (favicon), dans une version simplifiée lisible à 16 pixels qui s'éclaircit automatiquement lorsque le navigateur est en thème sombre.

Le bas de chaque page d'administration (pages accessibles après connexion) comporte, à droite, un lien « À propos » (« About » en anglais). Il ouvre une fenêtre centrée dans la page présentant, centrés, le logo du produit en 64 × 64 pixels, la mention « © Thales 2026 - Tous droits réservés » puis la mention « Auteur : Daniel Glazman », dans la langue de l'interface. Un bouton en forme de croix, en haut à droite de la fenêtre, la ferme ; la touche Échap la ferme également.

## Langues de l'interface

L'interface complète du produit est disponible en français et en anglais : pages des comptes, des évènements et du connecteur, connexion, page d'inscription publique et pages d'erreur.

Chaque page affiche en haut un bouton de changement de langue (FR | EN). Le choix est mémorisé pour les visites suivantes. Sans choix explicite, la langue suit celle du navigateur. Pour la page d'inscription d'un évènement, c'est la langue de l'évènement qui s'applique.

Les mails envoyés aux invités et aux inscrits sont toujours rédigés dans la langue de l'évènement, quelle que soit la langue de l'interface de la personne qui les envoie.

## Comptes

Les comptes sont de deux natures : Administrateur et Créateur.

Chaque compte est une adresse mail, nom, prénom, mot de passe. Le mot de passe comporte au moins 12 caractères, dont au moins une lettre et un chiffre. Chaque utilisateur peut modifier ses nom, prénom et mot de passe depuis son profil.

Le service, lors de son premier lancement, demande à l'usager un premier compte Administrateur.

Un Administrateur peut créer de nouveaux Administrateurs et des Créateurs. Il peut également éditer et même supprimer leurs comptes. Un Administrateur ne peut ni supprimer son propre compte ni retirer ses propres droits d'Administrateur. Les évènements d'un compte supprimé restent accessibles aux Administrateurs et à leurs autres Créateurs.

Un Administrateur configure également la clé d'accès Google Maps utilisée pour les cartes insérées dans les textes riches (voir la section Évènements). Cette clé reste secrète : elle n'est jamais affichée ni transmise aux visiteurs.

### Demande de création de compte

Une personne qui n'a pas de compte peut, depuis la page de connexion, demander la création d'un compte de Créateur. Elle fournit toutes les informations nécessaires : adresse mail, nom, prénom et mot de passe. Une demande ne peut porter que sur un compte de Créateur. Une seule demande peut être en attente par adresse mail, et une adresse qui possède déjà un compte ne peut pas faire de demande.

La liste des demandes en cours est visible sur la page d'accueil des Administrateurs, au-dessus de la liste de leurs évènements. Pour chaque demande, un Administrateur peut :

- l'**accepter** : le compte de Créateur est alors créé avec le mot de passe choisi par le demandeur, et un mail d'acceptation lui est envoyé dans la langue qu'il utilisait lors de sa demande ;
- la **refuser** : la demande est alors définitivement retirée de la liste, sans envoi de mail.

### Droits

Un Créateur peut créer, gérer, modifier, supprimer des évènements. Un Créateur peut également attacher un de ses évènements à un autre Créateur sans supprimer ses propres droits sur l'évènement en question. Tout Créateur d'un évènement peut retirer un autre Créateur de cet évènement, mais un évènement conserve toujours au moins un Créateur.

Tout Administrateur dispose des droits de Créateur sur l'ensemble des évènements, et peut lui-même créer des évènements.

### Listes d'évènements

Un Créateur a accès dans son compte à la liste de ses évènements dans un tableau présentant pour chaque évènement :

- son titre ;
- sa première date de réalisation ;
- le nombre d'inscrits ;
- le nombre de demandes d'inscription non encore confirmées ;
- la capacité restante ;
- la date de création de l'évènement.

Le tableau est triable sur chaque colonne.

Les évènements sont répartis en deux listes :

- les évènements **actifs**, dont au moins une date est en cours ou à venir ;
- les évènements **passés**, dont toutes les dates sont terminées.

Un évènement devient passé à l'heure de fin de sa dernière date. Un bouton de choix « Actifs / Passés » permet d'afficher l'une ou l'autre de ces listes. Seule une liste est visible à la fois, et le nombre d'évènements de chacune est indiqué sur le bouton. À l'arrivée sur la page d'accueil, ce sont les évènements actifs qui sont affichés.

Tout Administrateur a accès à l'ensemble des évènements créés par tous les Créateurs, par une liste de même nature. Un bouton de choix « Tous / Les miens » lui permet de restreindre la liste à ses propres évènements. Ce bouton se combine avec le choix « Actifs / Passés ».

## Evènements

Un évènement est un "Séminaire" ou un "Webinar".
Un Séminaire peut être réalisé en présentiel, ou à la fois en présentiel et distanciel.
Un Webinar est toujours en distanciel : dans le formulaire, les choix « Présentiel » et « Présentiel et distanciel » sont désactivés pour un Webinar.

Un Séminaire est donc nécessairement limité par la capacité maximale en places assises du lieu hébergeant le séminaire. Un Webinar peut avoir une capacité maximale d'auditeurs mais pas nécessairement.

Tout évènement dispose des caractéristiques suivantes :

- un titre
- une image de bandeau optionnelle qui sera utilisée en arrière-plan du bandeau de titre de la page d'inscription à l'évènement ; dans la vue de création ou de modification de l'évènement, un aperçu de l'image choisie est affiché, et l'image peut être remplacée ou retirée
- une case à cocher « Inclure le titre de l'évènement dans la bannière », non cochée par défaut, qui détermine l'emplacement du titre sur la page d'inscription (voir la section Inscription)
- une description multi-lignes optionnelle complète, en texte riche et pouvant contenir images et liens
- une ou plusieurs dates avec pour chaque date un horaire de début et de fin
- un lieu de l'évènement optionnel
- un type d'invitation, ouverte ou restreinte à une liste donnée d'adresses mail
- une langue de l'évènement, français ou anglais
- une date d'inscription au plus tard, les inscriptions après cette date étant refusées
- un ou plusieurs Créateur(s)
- une description optionnelle en une ligne de l'autorité invitante
- un type de validation d'inscription : "sans validation" ou "validation par un Créateur"
- un formulaire d'inscription, complété si besoin de questions propres à l'évènement (voir la section Formulaire d'inscription)

Le titre, la description, le lieu et l'autorité invitante se saisissent en français et en anglais. Seul le titre en français est obligatoire : la version anglaise est entièrement optionnelle. Tout champ laissé vide en anglais est remplacé par sa version française sur la page d'inscription et dans les mails.

Pour une invitation restreinte, seules les adresses de la liste peuvent s'inscrire. Les adresses auxquelles une invitation est envoyée sont automatiquement ajoutées à cette liste.

La vue d'un évènement par un Créateur doit permettre de visualiser et éditer toutes ces informations. Elle est organisée en onglets :

- Détails ;
- Invitations ;
- Communication ;
- Inscriptions ;
- Sans réponse ;
- Créateurs.

En haut de la vue, des indicateurs présentent le nombre d'inscrits confirmés, le nombre de demandes à traiter, le nombre d'invitations envoyées et la date de clôture des inscriptions. Dans le cas d'un évènement ayant une capacité maximale non nulle, la capacité restante doit être présentée en haut de page.

La capacité restante est la capacité maximale diminuée du nombre d'inscriptions confirmées et du nombre de demandes en attente : une demande en attente réserve une place. La suppression d'une inscription ou d'une demande libère la place. La capacité maximale ne peut pas être fixée en dessous du nombre d'inscriptions et de demandes en cours.

Elle doit également permettre d'envoyer à une ou plusieurs adresses mail une invitation attirante reprenant toutes les informations essentielles ci-dessus ainsi qu'un lien vers un formulaire d'inscription qui, le cas échéant, gérera la capacité maximale de la salle en fonction du nombre de personnes déjà inscrites. Cette fonctionnalité doit également permettre de charger une liste d'adresses mail depuis un fichier textuel, une adresse par ligne. Précisions :

- chaque destinataire reçoit un mail personnel, sans voir les adresses des autres invités ;
- l'invitation est rédigée dans la langue de l'évènement et propose un lien vers la version dans l'autre langue ;
- un aperçu permet de visualiser l'invitation telle qu'elle sera reçue ;
- l'envoi n'est possible que si l'évènement est en ligne, pour que le lien d'inscription fonctionne ;
- les adresses déjà inscrites ne sont pas réinvitées, et les adresses invalides sont signalées.

Un bilan indique le nombre de messages envoyés et les éventuels échecs.

De même, cette vue doit permettre à un Créateur d'envoyer un mail, indépendant des invitations, composé en texte riche dans l'application. Les destinataires peuvent être :

- une ou plusieurs adresses mail ;
- toutes les adresses mails contenues dans un fichier texte à fournir, comme au-dessus ;
- en un clic, les inscrits confirmés, les demandes en attente ou les invités sans réponse.

Un Créateur peut mettre en ligne, via un URL unique et stable dans l'application, une vue dédiée aux personnes souhaitant s'inscrire à l'évènement.
Une fois mis en ligne, la mise en ligne de l'évènement peut être annulée par n'importe quel de ses Créateurs. L'URL reste la même si l'évènement est remis en ligne.

Un Créateur peut supprimer définitivement un évènement, avec ses inscriptions et son historique d'invitations.

De plus, la vue Détails doit permettre, pour toute zone de texte riche éditable, à un Créateur (et donc à un Administrateur également) de sauvegarder dans son compte le texte riche complet avec son style pour un usage ultérieur. Pour cela, chaque zone de texte riche comportera un petit menu matérialisé par le caractère « doubles flèches opposées » (⇄) qui permettra d'importer un texte riche sauvegardé au point d'insertion ou de sauvegarder la totalité du texte riche présent dans la zone pour le créateur.

Chaque zone de texte riche comporte également, dans sa barre d'outils, un bouton dont l'icône est le marqueur rouge de Google Maps. Il ouvre une fenêtre demandant l'adresse d'un lieu, puis insère au point d'insertion une petite carte statique Google Maps du lieu, suivie d'un bouton « Ouvrir dans Google Maps » (« Open in Google Maps » dans une zone anglaise) qui ouvre Google Maps sur cette adresse dans un nouvel onglet. Si aucune clé Google Maps n'est configurée, seul ce bouton est inséré et l'utilisateur en est averti.

Enfin, la vue Détails doit contenir, dans sa partie Contenu, une liste de zones de texte riche additionnelles, jusqu'à 16 zones au choix du Créateur. Un bouton « Ajouter un onglet d'informations » sera inclus. L'ajout d'une telle zone dans une langue l'ajoutera donc automatiquement dans l'autre langue. La liste présentera le titre de chaque zone.

Un Créateur doit pouvoir changer l'ordre de ces zones, par clic long/déplacement/déposer dans la liste. Une zone additionnelle doit également pouvoir être supprimée. Un clic simple sur un élément de la liste ouvrira l'élément, en mode accordéon, pour y éditer son titre et le texte riche associé. Une seule zone additionnelle peut être ouverte en édition à la fois : ouvrir une zone referme celle qui était ouverte, et la même zone est ouverte dans les deux langues. La zone d'édition bénéficiera du menu import/sauvegarde décrit ci-dessus.

Le texte riche de chacune de ces zones sera repris sur la page d'inscription de l'évènement sous forme d'onglet dont le titre sera le titre de la zone. La description de l'évènement constitue alors le premier onglet, intitulé « Présentation » (« Overview » en anglais) ; un onglet dont le titre ou le texte anglais n'est pas renseigné reprend le contenu français sur la page anglaise.

## Formulaire d'inscription

Le formulaire d'inscription demande toujours le prénom, le nom, l'unité et l'adresse mail. Une case de la vue Détails permet de ne pas demander l'unité pour un évènement donné.

Chaque évènement peut en outre ajouter à son formulaire jusqu'à 20 questions de son choix, affichées après ces champs. Sans question ajoutée, le formulaire reste limité aux champs fixes. Dix types de questions sont proposés ; tous ont un libellé, un texte d'aide facultatif et une case « Réponse obligatoire » :

| Type | Affichage sur le formulaire | Réglages propres |
| --- | --- | --- |
| Choix unique | Boutons radio | 2 à 20 options ; option « Autre (précisez) » facultative, avec une zone de saisie |
| Choix unique (liste) | Liste déroulante | 2 à 50 options |
| Choix multiples | Cases à cocher | 2 à 20 options ; nombre minimal et maximal de choix ; option « Autre (précisez) » facultative |
| Oui / Non | Deux boutons radio | — |
| Texte court | Champ d'une ligne | Longueur maximale (200 au plus) ; format libre, numéro de téléphone ou adresse mail |
| Texte long | Zone de texte de plusieurs lignes | Longueur maximale (2 000 au plus) |
| Nombre | Champ numérique | Minimum, maximum, nombres entiers ou décimaux |
| Date | Sélecteur de date | Date au plus tôt et au plus tard |
| Consentement | Une case à cocher et un texte (pouvant contenir un lien) | Toujours obligatoire |
| Titre de section | Un intertitre et un texte de présentation, sans saisie | — |

Les libellés, textes d'aide et options se saisissent en français et, de façon facultative, en anglais ; un libellé anglais vide est remplacé par sa version française.

Les questions se gèrent dans la vue Détails, dans une partie « Formulaire d'inscription » :

- un bouton « Ajouter une question » ouvre la liste des dix types ; la question est créée à la fin de la liste ;
- chaque ligne de la liste montre le type, le libellé et la mention « obligatoire » ; un clic l'ouvre pour la modifier, en mode accordéon : une seule question est ouverte à la fois ;
- le Créateur change l'ordre des questions à tout moment, par appui long puis glisser-déposer (souris ou doigt), ou au clavier avec Alt + flèche haut / bas. L'ordre de la liste est celui du formulaire d'inscription ;
- les options d'une question à choix se réordonnent de la même façon ; coller plusieurs lignes dans une option crée une option par ligne ;
- un bouton « Aperçu du formulaire » montre le formulaire tel que le verra l'invité, en français et en anglais, d'après les réglages en cours ;
- les questions d'un autre évènement dont le Créateur a la charge peuvent être copiées à la suite des questions existantes.

Une question qui a déjà reçu des réponses ne peut plus être modifiée d'une façon qui rendrait ces réponses fausses :

| Situation | Règle |
| --- | --- |
| Corriger un libellé, un texte d'aide ou une traduction | Toujours permis |
| Ajouter une question ou une option | Permis ; les inscrits existants n'ont pas de réponse à la nouvelle question |
| Rendre une question obligatoire | Permis ; ne s'applique qu'aux nouvelles inscriptions |
| Supprimer une option déjà choisie | Refusé ; l'option peut être masquée : elle n'est plus proposée, mais reste dans les réponses |
| Changer le type d'une question ayant des réponses | Refusé |
| Supprimer une question ayant des réponses | Permis après une confirmation indiquant le nombre de réponses perdues |

## Gestion des inscriptions

La vue d'un évènement par un Créateur permet également de lister toutes les inscriptions, qu'elles doivent être validées ou pas.
Dans le cas d'un évènement avec "validation par un Créateur", tout Créateur de l'évènement peut confirmer une demande d'inscription, dé-confirmer une demande d'inscription et supprimer une demande d'inscription. La confirmation d'une demande d'inscription envoie un mail au demandeur précisant le changement de statut de sa demande. La dé-confirmation lui envoie également un mail l'informant que sa demande est de nouveau en attente.

Une demande d'inscription ou une inscription contiennent au moins le nom, le prénom, l'unité (sauf si l'évènement ne la demande pas) et l'adresse mail du demandeur, ainsi que ses réponses aux questions du formulaire. Elle est toujours logée avec la date de la demande ou de l'inscription. La liste présentée aux Créateurs montre toutes ces informations dans un tableau et permet de les exporter au format CSV, utilisable directement dans un tableur. Le tableau peut être trié selon chacune de ses colonnes.

Une même adresse mail ne peut s'inscrire qu'une seule fois à un évènement.

Les réponses aux questions du formulaire suivent chaque inscription :

- dans la liste des inscriptions, un bouton « Réponses » déplie les réponses de la personne ; une ou deux questions peuvent aussi être affichées comme colonnes supplémentaires, triables ;
- un encart « Réponses » compte, pour chaque question à choix, oui / non ou consentement, les réponses par option, en distinguant inscriptions confirmées et demandes en attente ;
- l'export CSV comporte une colonne par question, après les colonnes habituelles (pour les choix multiples, les options choisies sont réunies dans une même cellule) ;
- l'accusé de réception et le mail de confirmation récapitulent les réponses de la personne, dans la langue de l'évènement ;
- le mail libre de l'onglet Communication peut être restreint, parmi les inscrits confirmés et les demandes en attente, à ceux qui ont donné une réponse précise à une question (par exemple les inscrits à un atelier).

La vue d'un évènement permet également de visualiser la liste des personnes ayant reçu une invitation et qui ne sont ni inscrites ni ayant soumis une demande d'inscription. Pour chacune, elle indique la date de la première invitation, la date du dernier envoi et le nombre d'envois. Un bouton permet de relancer en une fois toutes ces personnes.

## Inscription

Comme précisé plus haut, chaque personne invitée reçoit un lien vers un URL unique correspondant à l'évènement. Cette page présente, en français et anglais avec un bouton permettant de changer de langue, toutes les informations concernant l'évènement ainsi que, le cas échéant, le nombre de places restantes.

La page ne contient pas directement le formulaire d'inscription, mais un bouton « Inscription » (« Registration »), repris à la fin de la présentation de l'évènement et, sur mobile, en bas de l'écran. Ce bouton ouvre une fenêtre centrée dans la page, qui défile si son contenu dépasse la hauteur de l'écran et occupe tout l'écran sur mobile. Elle rappelle les dates et les places restantes, puis présente le formulaire complet : champs fixes et questions de l'évènement, dans l'ordre choisi et dans la langue de la page. Un bouton en forme de croix en haut à droite, la touche Échap ou un bouton « Annuler » la ferment ; les réponses déjà saisies sont conservées si la fenêtre est rouverte. Après l'envoi, la fenêtre affiche le résultat, avec le bouton « Ajouter à mon calendrier » ; en cas d'erreur, elle se rouvre avec les réponses saisies et un message sous chaque question à corriger. L'adresse de la page suivie de « #inscription » ouvre directement la fenêtre.

S'il ne reste plus de place disponible, il n'est pas possible de s'inscrire : le bouton « Inscription » est alors remplacé par un message. Il n'est pas non plus possible de s'inscrire après la date limite d'inscription, ni, pour une invitation restreinte, avec une adresse qui ne figure pas dans la liste des invités. Si l'évènement n'est pas ou plus en ligne, la page indique qu'il n'est pas disponible.

À côté des dates, un bouton « Ajouter à mon calendrier » (« Add to my calendar ») télécharge un fichier au format iCalendar (.ics) qui ajoute l'évènement complet à l'agenda du visiteur : une entrée par date avec ses horaires, le titre, le lieu, la description, l'autorité invitante, le contenu des onglets d'informations et le lien vers la page d'inscription, dans la langue de la page.

Lorsqu'une image de bandeau est définie pour l'évènement, elle est affichée sans voile et sans répétition en arrière-plan du bandeau de titre de cette page, mise à l'échelle pour tenir entière dans le bandeau. Le bandeau adopte les proportions de l'image : il se retaille avec elle lorsque la largeur de la fenêtre du navigateur change, de sorte que l'image n'est jamais tronquée. Lorsque le titre est inclus dans le bandeau et qu'il demande plus de hauteur que l'image (fenêtre étroite), le bandeau s'agrandit pour le contenir.

Si la case « Inclure le titre de l'évènement dans la bannière » est cochée, la mention de l'autorité invitante, le titre de l'évènement et les descripteurs encadrés qui le suivent (type, format, langue) sont affichés dans le bandeau ; le titre et les descripteurs y sont centrés lorsqu'une image de bandeau est définie. Si la case n'est pas cochée, le bandeau ne contient que son fond (image ou fond bleu) : la mention de l'autorité invitante, le titre et les descripteurs s'affichent dans le cadre situé juste sous le bandeau, avant les dates.

Si l'évènement est en inscription sans validation, l'envoi du formulaire répond une confirmation d'inscription. Un mail de confirmation est également envoyé à la personne inscrite.
Si l'évènement est en "validation par un Créateur", l'envoi du formulaire confirme que la demande d'inscription a été envoyée et sera prochainement traitée. Un mail d'accusé de réception est également envoyé au demandeur.

## Cybersécurité

Chaque version du produit subira une étude de cybersécurité qui corrigera les éventuelles failles découvertes.

Le produit protège les comptes contre les tentatives répétées de connexion et limite le nombre d'inscriptions et de demandes de compte envoyées depuis un même poste. Une session inactive pendant deux heures est fermée. Les secrets de connexion à la messagerie Exchange sont conservés chiffrés.
