<?php

namespace App\Form;

use App\Entity\Lead;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class LeadType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'Prénom'])
            ->add('lastName', TextType::class, ['label' => 'Nom'])
            ->add('company', TextType::class, ['label' => 'Entreprise', 'required' => false])
            ->add('email', EmailType::class, ['label' => 'Email', 'required' => false])
            ->add('estimatedAmount', MoneyType::class, [
                'label' => 'Montant estimé',
                'currency' => 'MAD',
                'required' => false,
            ])
            ->add('assignedTo', EntityType::class, [
                'class' => User::class,
                'choice_label' => static fn (User $user): string => $user->getFirstName().' '.$user->getLastName(),
                'label' => 'Commercial assigné',
                'required' => false,
                'placeholder' => 'Non assigné',
                'query_builder' => static fn ($repository) => $repository->createQueryBuilder('u')
                    ->andWhere('u.isActive = true')
                    ->orderBy('u.firstName', 'ASC'),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Lead::class,
        ]);
    }
}
