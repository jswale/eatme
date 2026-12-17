<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $new = null === $builder->getData()?->id;
        $builder
            ->add('username', null, ['label' => 'User.Field.username'])
            ->add('name', null, ['label' => 'User.Field.name']);
        if ($options['with_role']) {
            $builder->add('admin', CheckboxType::class, ['label' => 'User.Field.role.admin', 'required' => false]);
        }
        $builder->add('plainPassword', RepeatedType::class, [
            'type' => PasswordType::class,
            'mapped' => false,
            'required' => $new,
            'invalid_message' => 'Error.Password.mismatch',
            'first_options' => ['label' => 'User.Field.password', 'help' => $new ? null : 'MyAccount.Field.password.help'],
            'second_options' => ['label' => 'User.CreateOrUpdate.Field.password.repeat'],
            'constraints' => $new ? [new Assert\NotBlank()] : [],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class, 'with_role' => false]);
    }
}
