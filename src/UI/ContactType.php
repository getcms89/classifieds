<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ContactType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $label = fn (string $key): string => $this->translator->trans($key, domain: 'classifieds', locale: $options['language']);
        $builder
            ->add('email', EmailType::class, [
                'label' => $label('contact.email'), 'constraints' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 254)],
                'attr' => ['autocomplete' => 'email', 'maxlength' => 254],
            ])->add('message', TextareaType::class, [
                'label' => $label('contact.message'), 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 2500)],
                'attr' => ['maxlength' => 2500, 'rows' => 6],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('language');
        $resolver->setDefaults([
            'translation_domain' => false, 'public_form' => 'classifieds_contact',
            // The board has its own language, which may not be the site's: protections speak it too.
            'public_form_language' => static fn (Options $options): string => $options['language'],
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'classifieds_contact';
    }
}
