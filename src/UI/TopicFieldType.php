<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Cms89\Classifieds\Domain\TopicField;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

final class TopicFieldType extends AbstractType
{
    public function __construct(private readonly TranslatorInterface $translations)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $label = fn (string $key): string => $this->translations->trans('topics.'.$key, domain: 'classifieds', locale: $options['language']);
        $builder->add('label', TextType::class, [
            'label' => $label('field_name'), 'attr' => ['maxlength' => TopicField::LABEL_LIMIT],
            'constraints' => [new Assert\NotBlank(), new Assert\Length(max: TopicField::LABEL_LIMIT)],
        ])->add('type', ChoiceType::class, [
            'label' => $label('field_type'), 'choices' => TopicField::TYPES,
            'choice_label' => static fn (string $type): string => $label('type.'.$type),
            'constraints' => [new Assert\NotBlank()],
        ])->add('choices', TextareaType::class, [
            'label' => $label('choices'), 'help' => $label('choices_help'), 'required' => false, 'empty_data' => '',
            'attr' => ['rows' => 5, 'maxlength' => 3000], 'constraints' => [new Assert\Length(max: 3000)],
        ])->add('required', CheckboxType::class, [
            'label' => $label('required'), 'required' => false,
        ])->add('version', HiddenType::class, [
            'mapped' => false, 'data' => (string) $options['version'],
            'constraints' => [new Assert\NotBlank(), new Assert\Regex('/\A[1-9][0-9]{0,8}\z/')],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired(['language', 'version']);
        $resolver->setAllowedTypes('language', 'string')->setAllowedTypes('version', 'int');
        $resolver->setDefault('translation_domain', false);
    }
}
