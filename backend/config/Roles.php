<?php
/**
 * The three roles of the application, written once.
 * We use Roles::ADMIN instead of typing 'admin' by hand, so a typo can't break a check.
 */
class Roles
{
    public const ADMIN = 'admin';
    public const PARENT = 'parent';
    public const TEACHER = 'teacher';
}
