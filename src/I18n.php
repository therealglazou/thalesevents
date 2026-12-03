<?php
declare(strict_types=1);

/** Textes bilingues de la page publique et des mails. */
final class I18n
{
    private const T = [
        'seminar'            => ['fr' => 'Séminaire', 'en' => 'Seminar'],
        'webinar'            => ['fr' => 'Webinar', 'en' => 'Webinar'],
        'onsite'             => ['fr' => 'En présentiel', 'en' => 'On-site'],
        'hybrid'             => ['fr' => 'Présentiel et distanciel', 'en' => 'On-site and online'],
        'remote'             => ['fr' => 'En ligne', 'en' => 'Online'],
        'overview'           => ['fr' => 'Présentation', 'en' => 'Overview'],
        'more_info'          => ['fr' => "Informations sur l'évènement", 'en' => 'Event information'],
        'dates'              => ['fr' => 'Date(s)', 'en' => 'Date(s)'],
        'location'           => ['fr' => 'Lieu', 'en' => 'Location'],
        'language'           => ['fr' => "Langue de l'évènement", 'en' => 'Event language'],
        'lang_fr'            => ['fr' => 'Français', 'en' => 'French'],
        'lang_en'            => ['fr' => 'Anglais', 'en' => 'English'],
        'deadline'           => ['fr' => "Inscription jusqu'au", 'en' => 'Register by'],
        'invited_by'         => ['fr' => 'Invitation de', 'en' => 'Invited by'],
        'add_to_calendar'    => ['fr' => 'Ajouter à mon calendrier', 'en' => 'Add to my calendar'],
        'ics_link'           => ['fr' => 'Page de l\'évènement et inscription', 'en' => 'Event page and registration'],
        'seats_left'         => ['fr' => 'places restantes', 'en' => 'seats left'],
        'seat_left'          => ['fr' => 'place restante', 'en' => 'seat left'],
        'full'               => ['fr' => 'Complet', 'en' => 'Fully booked'],
        'full_msg'           => ['fr' => "Cet évènement est complet : il n'est plus possible de s'inscrire.", 'en' => 'This event is fully booked: registration is no longer possible.'],
        'closed_msg'         => ['fr' => 'La date limite d\'inscription est dépassée.', 'en' => 'The registration deadline has passed.'],
        'register'           => ['fr' => "S'inscrire", 'en' => 'Register'],
        'request'            => ['fr' => "Demander l'inscription", 'en' => 'Request registration'],
        'register_title'     => ['fr' => 'Inscription', 'en' => 'Registration'],
        'first_name'         => ['fr' => 'Prénom', 'en' => 'First name'],
        'last_name'          => ['fr' => 'Nom', 'en' => 'Last name'],
        'unit'               => ['fr' => 'Unité / entité', 'en' => 'Unit / entity'],
        'email'              => ['fr' => 'Adresse e-mail', 'en' => 'Email address'],
        'required'           => ['fr' => 'Tous les champs sont obligatoires.', 'en' => 'All fields are required.'],
        'validation_note'    => ['fr' => 'Les inscriptions sont soumises à validation par les organisateurs.', 'en' => 'Registrations are subject to approval by the organisers.'],
        'restricted_note'    => ['fr' => 'Évènement sur invitation : utilisez l\'adresse e-mail à laquelle vous avez été invité(e).', 'en' => 'Invitation-only event: please use the email address you were invited with.'],
        'not_invited'        => ['fr' => "Cette adresse e-mail ne figure pas parmi les invités de l'évènement.", 'en' => 'This email address is not on the guest list for this event.'],
        'already'            => ['fr' => 'Une inscription existe déjà pour cette adresse e-mail.', 'en' => 'A registration already exists for this email address.'],
        'invalid'            => ['fr' => 'Merci de remplir correctement tous les champs.', 'en' => 'Please fill in all fields correctly.'],
        'done_confirmed'     => ['fr' => 'Votre inscription est confirmée', 'en' => 'Your registration is confirmed'],
        'done_confirmed_txt' => ['fr' => 'Un e-mail de confirmation vous a été envoyé. À bientôt !', 'en' => 'A confirmation email has been sent to you. See you soon!'],
        'done_pending'       => ['fr' => "Votre demande d'inscription a bien été envoyée", 'en' => 'Your registration request has been sent'],
        'done_pending_txt'   => ['fr' => 'Elle sera prochainement traitée par les organisateurs. Vous recevrez un e-mail dès sa confirmation.', 'en' => 'It will be reviewed shortly by the organisers. You will receive an email once it is confirmed.'],
        'unavailable'        => ['fr' => "Cet évènement n'est pas ou plus disponible.", 'en' => 'This event is not available.'],
        'too_many'           => ['fr' => 'Trop de tentatives, merci de réessayer plus tard.', 'en' => 'Too many attempts, please try again later.'],
        'back'               => ['fr' => "Retour à l'évènement", 'en' => 'Back to the event'],
        'mail_invite_intro'  => ['fr' => 'Vous êtes invité(e) à', 'en' => 'You are invited to'],
        'mail_cta'           => ['fr' => "Je m'inscris", 'en' => 'Register now'],
        'mail_other_lang'    => ['fr' => 'Read this invitation in English', 'en' => 'Lire cette invitation en français'],
        'mail_footer'        => ['fr' => 'Message envoyé via ThalesEvents.', 'en' => 'Message sent via ThalesEvents.'],
        'mail_confirm_subj'  => ['fr' => 'Inscription confirmée', 'en' => 'Registration confirmed'],
        'mail_confirm_body'  => ['fr' => 'Bonjour %s,<br><br>Nous avons le plaisir de vous confirmer votre inscription à l\'évènement ci-dessous.', 'en' => 'Dear %s,<br><br>We are pleased to confirm your registration for the event below.'],
        'mail_pending_subj'  => ['fr' => "Demande d'inscription reçue", 'en' => 'Registration request received'],
        'mail_pending_body'  => ['fr' => 'Bonjour %s,<br><br>Votre demande d\'inscription a bien été reçue. Elle sera prochainement traitée par les organisateurs ; vous recevrez un e-mail lors de sa confirmation.', 'en' => 'Dear %s,<br><br>Your registration request has been received. It will be reviewed shortly by the organisers; you will receive an email once it is confirmed.'],
        'mail_unconfirm_subj'=> ['fr' => 'Mise à jour de votre inscription', 'en' => 'Update on your registration'],
        'mail_unconfirm_body'=> ['fr' => 'Bonjour %s,<br><br>Votre inscription à l\'évènement ci-dessous est repassée au statut « en attente de validation ». Les organisateurs reviendront vers vous.', 'en' => 'Dear %s,<br><br>Your registration for the event below is back to "pending approval". The organisers will get back to you.'],
        'mail_view'          => ['fr' => "Voir l'évènement", 'en' => 'View the event'],
    ];

    public static function t(string $key, string $lang): string
    {
        return self::T[$key][$lang] ?? self::T[$key]['fr'] ?? $key;
    }

    public static function lang(?string $lang, string $default = 'fr'): string
    {
        return in_array($lang, ['fr', 'en'], true) ? $lang : $default;
    }
}
