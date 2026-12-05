<?php
declare(strict_types=1);

/** Construction des mails liés aux évènements (invitations, confirmations, communications). */
final class EventMail
{
    public static function invitation(array $e): array
    {
        $lang = $e['language'];
        $other = $lang === 'fr' ? 'en' : 'fr';
        $html = View::partial('mail/event', [
            'lang'       => $lang,
            'e'          => $e,
            'dates'      => EventRepo::dates((int) $e['id']),
            'kicker'     => I18n::t('mail_invite_intro', $lang),
            'intro'      => '',
            'details'    => true,
            'cta_label'  => I18n::t('mail_cta', $lang),
            'cta_url'    => EventRepo::publicUrl($e, $lang),
            'other_url'  => EventRepo::publicUrl($e, $other),
            'other_label'=> I18n::t('mail_other_lang', $lang),
            'body'       => '',
            'show_seats' => true,
        ]);
        $subject = I18n::t($e['type'], $lang) . ' – ' . EventRepo::title($e, $lang);
        return [$subject, $html];
    }

    /** $kind : confirmed | pending | unconfirmed */
    public static function status(array $e, array $reg, string $kind): array
    {
        $lang = $e['language'];
        $key = ['confirmed' => 'confirm', 'pending' => 'pending', 'unconfirmed' => 'unconfirm'][$kind];
        $html = View::partial('mail/event', [
            'lang'       => $lang,
            'e'          => $e,
            'dates'      => EventRepo::dates((int) $e['id']),
            'kicker'     => I18n::t('mail_' . $key . '_subj', $lang),
            'intro'      => sprintf(I18n::t('mail_' . $key . '_body', $lang), e($reg['first_name'] . ' ' . $reg['last_name'])),
            'details'    => true,
            'recap'      => $kind === 'unconfirmed' ? [] : FormFields::recap(FormFields::forEvent((int) $e['id']), FormFields::answersForRegistration((int) $reg['id']), $lang),
            'cta_label'  => I18n::t('mail_view', $lang),
            'cta_url'    => EventRepo::publicUrl($e, $lang),
            'other_url'  => null,
            'other_label'=> '',
            'body'       => '',
        ]);
        return [I18n::t('mail_' . $key . '_subj', $lang) . ' – ' . EventRepo::title($e, $lang), $html];
    }

    public static function custom(array $e, string $bodyHtml): string
    {
        $lang = $e['language'];
        return View::partial('mail/event', [
            'lang'       => $lang,
            'e'          => $e,
            'dates'      => [],
            'kicker'     => EventRepo::title($e, $lang),
            'intro'      => '',
            'details'    => false,
            'cta_label'  => $e['is_published'] ? I18n::t('mail_view', $lang) : '',
            'cta_url'    => EventRepo::publicUrl($e, $lang),
            'other_url'  => null,
            'other_label'=> '',
            'body'       => $bodyHtml,
        ]);
    }
}
