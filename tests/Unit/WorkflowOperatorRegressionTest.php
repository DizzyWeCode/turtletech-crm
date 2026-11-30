<?php

use Webkul\Automation\Helpers\Validator;

it('evaluates persisted equality aliases without undefined results', function (string $operator, mixed $value, mixed $actual, bool $expected) {
    expect((new Validator)->validateAttribute(['operator' => $operator, 'value' => $value], $actual))->toBe($expected);
})->with([
    ['=', 'open', 'open', true],
    ['=', 'open', 'closed', false],
    ['==', ['a', 'b'], ['b'], true],
    ['!=', 'open', 'closed', true],
    ['unsupported', 'open', 'open', false],
    ['!unsupported', 'open', 'closed', false],
    ['{}', ['missing'], 'actual', false],
    ['!{}', ['missing'], 'actual', true],
]);

it('fails closed for missing operators and unknown persisted workflow conditions', function () {
    $validator = new Validator;
    expect($validator->validateAttribute(['value' => 'open'], 'open'))->toBeFalse();
    $workflow = (object) ['condition_type' => 'and', 'conditions' => [[
        'attribute' => 'status', 'attribute_type' => 'text', 'operator' => 'invalid', 'value' => 'open',
    ]]];
    expect($validator->validate($workflow, (object) ['status' => 'open']))->toBeFalse();
    $workflow->conditions[0]['operator'] = '=';
    expect($validator->validate($workflow, (object) ['status' => 'open']))->toBeTrue();
});
