<?php

use Symfony\Component\Finder\Finder;

arch('agents does not use the workflows package')
    ->expect('Agent1o1\Agents')
    ->not->toUse('Agent1o1\Workflows');

it('never refers to the app', function () {
    $references = [];

    foreach (Finder::create()->files()->in(dirname(__DIR__).'/src')->name('*.php') as $file) {
        foreach (PhpToken::tokenize($file->getContents()) as $token) {
            if ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED]) && str_starts_with(ltrim($token->text, '\\'), 'App\\')) {
                $references[] = $file->getRelativePathname().': '.$token->text;
            }
        }
    }

    expect($references)->toBeEmpty();
});
