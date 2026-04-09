<?php

namespace App\Form;

use App\Entity\Candidat;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;

class CandidatType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', null, ['constraints' => [new NotBlank(), new Length(max: 255)]])
            ->add('prenom', null, ['constraints' => [new NotBlank(), new Length(max: 255)]])
            ->add('cin', IntegerType::class, ['constraints' => [new NotBlank(), new Positive()]])
            ->add('tel', IntegerType::class, ['constraints' => [new NotBlank(), new Positive()]])
            ->add('email', null, ['constraints' => [new NotBlank(), new Email(), new Length(max: 255)]])
            ->add('adresse', null, ['constraints' => [new NotBlank(), new Length(max: 255)]])
            ->add('cv', null, ['constraints' => [new NotBlank(), new Length(max: 255)]])
            ->add('statut', ChoiceType::class, [
                'choices' => [
                    'Nouveau' => 'Nouveau',
                    'Offre envoyée' => 'Offre envoyée',
                    'Deuxième entretien' => 'Deuxième entretien',
                    'Acceptée' => 'Acceptée',
                    'Refusée' => 'Refusée',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Candidat::class,
        ]);
    }
}
