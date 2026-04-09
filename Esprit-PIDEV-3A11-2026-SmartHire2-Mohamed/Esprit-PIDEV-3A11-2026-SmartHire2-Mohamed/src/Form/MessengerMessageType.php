<?php

namespace App\Form;

use App\Entity\MessengerMessage;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class MessengerMessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('body', TextareaType::class, ['constraints' => [new NotBlank()]])
            ->add('headers', TextareaType::class, ['constraints' => [new NotBlank()]])
            ->add('queueName', null, ['constraints' => [new NotBlank(), new Length(max: 190)]])
            ->add('createdAt', DateTimeType::class, ['widget' => 'single_text'])
            ->add('availableAt', DateTimeType::class, ['widget' => 'single_text'])
            ->add('deliveredAt', DateTimeType::class, ['widget' => 'single_text', 'required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MessengerMessage::class,
        ]);
    }
}
