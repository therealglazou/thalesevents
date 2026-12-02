# ThalesEvents - Spécification fonctionnelle

*Version 1.6 — 2 décembre 2026. Ce document reprend la spécification initiale et y intègre les évolutions décidées depuis.*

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

## Langues de l'interface

L'interface complète du produit est disponible en français et en anglais : pages des comptes, des évènements et du connecteur, connexion, page d'inscription publique et pages d'erreur.

Chaque page affiche en haut un bouton de changement de langue (FR | EN). Le choix est mémorisé pour les visites suivantes. Sans choix explicite, la langue suit celle du navigateur. Pour la page d'inscription d'un évènement, c'est la langue de l'évènement qui s'applique.

Les mails envoyés aux invités et aux inscrits sont toujours rédigés dans la langue de l'évènement, quelle que soit la langue de l'interface de la personne qui les envoie.

## Comptes

Les comptes sont de deux natures : Administrateur et Créateur.

Chaque compte est une adresse mail, nom, prénom, mot de passe. Le mot de passe comporte au moins 12 caractères, dont au moins une lettre et un chiffre. Chaque utilisateur peut modifier ses nom, prénom et mot de passe depuis son profil.

Le service, lors de son premier lancement, demande à l'usager un premier compte Administrateur.

Un Administrateur peut créer de nouveaux Administrateurs et des Créateurs. Il peut également éditer et même supprimer leurs comptes. Un Administrateur ne peut ni supprimer son propre compte ni retirer ses propres droits d'Administrateur. Les évènements d'un compte supprimé restent accessibles aux Administrateurs et à leurs autres Créateurs.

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
- une description multi-lignes optionnelle complète, en texte riche et pouvant contenir images et liens
- une ou plusieurs dates avec pour chaque date un horaire de début et de fin
- un lieu de l'évènement optionnel
- un type d'invitation, ouverte ou restreinte à une liste donnée d'adresses mail
- une langue de l'évènement, français ou anglais
- une date d'inscription au plus tard, les inscriptions après cette date étant refusées
- un ou plusieurs Créateur(s)
- une description optionnelle en une ligne de l'autorité invitante
- un type de validation d'inscription : "sans validation" ou "validation par un Créateur"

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

## Gestion des inscriptions

La vue d'un évènement par un Créateur permet également de lister toutes les inscriptions, qu'elles doivent être validées ou pas.
Dans le cas d'un évènement avec "validation par un Créateur", tout Créateur de l'évènement peut confirmer une demande d'inscription, dé-confirmer une demande d'inscription et supprimer une demande d'inscription. La confirmation d'une demande d'inscription envoie un mail au demandeur précisant le changement de statut de sa demande. La dé-confirmation lui envoie également un mail l'informant que sa demande est de nouveau en attente.

Une demande d'inscription ou une inscription contiennent au moins le nom, le prénom, l'unité et l'adresse mail du demandeur. Elle est toujours logée avec la date de la demande ou de l'inscription. La liste présentée aux Créateurs montre toutes ces informations dans un tableau et permet de les exporter au format CSV, utilisable directement dans un tableur. Le tableau peut être trié selon chacune de ses colonnes.

Une même adresse mail ne peut s'inscrire qu'une seule fois à un évènement.

La vue d'un évènement permet également de visualiser la liste des personnes ayant reçu une invitation et qui ne sont ni inscrites ni ayant soumis une demande d'inscription. Pour chacune, elle indique la date de la première invitation, la date du dernier envoi et le nombre d'envois. Un bouton permet de relancer en une fois toutes ces personnes.

## Inscription

Comme précisé plus haut, chaque personne invitée reçoit un lien vers un URL unique correspondant à l'évènement. Cette page présente, en français et anglais avec un bouton permettant de changer de langue, toutes les informations concernant l'évènement ainsi que, le cas échéant, le nombre de places restantes. S'il ne reste plus de place disponible, il n'est pas possible de s'inscrire. Il n'est pas non plus possible de s'inscrire après la date limite d'inscription, ni, pour une invitation restreinte, avec une adresse qui ne figure pas dans la liste des invités. Si l'évènement n'est pas ou plus en ligne, la page indique qu'il n'est pas disponible.

Si l'évènement est en inscription sans validation, l'envoi du formulaire répond une confirmation d'inscription. Un mail de confirmation est également envoyé à la personne inscrite.
Si l'évènement est en "validation par un Créateur", l'envoi du formulaire confirme que la demande d'inscription a été envoyée et sera prochainement traitée. Un mail d'accusé de réception est également envoyé au demandeur.

## Cybersécurité

Chaque version du produit subira une étude de cybersécurité qui corrigera les éventuelles failles découvertes.

Le produit protège les comptes contre les tentatives répétées de connexion et limite le nombre d'inscriptions et de demandes de compte envoyées depuis un même poste. Une session inactive pendant deux heures est fermée. Les secrets de connexion à la messagerie Exchange sont conservés chiffrés.
