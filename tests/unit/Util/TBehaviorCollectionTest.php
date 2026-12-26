<?php

namespace Prado\Test\Unit\Util;

use Prado\Util\TBehavior;
use Prado\Util\TBehaviorCollection;
use Prado\TComponent;

class TCollectableBehavior extends TBehavior
{
    private string $_tag = '';

    public function getTag(): string
    {
        return $this->_tag;
    }

    public function setTag(string $value): void
    {
        $this->_tag = $value;
    }
}

class TBehaviorCollectionTest extends \PHPUnit\Framework\TestCase
{
    public function testNameAndEmpty()
    {
        $col = new TBehaviorCollection('assets');
        $this->assertSame('assets', $col->getName());
        $this->assertSame(0, $col->getCount());
        $this->assertSame([], $col->getBehaviorDefinitions());
    }

    public function testAttachBehaviorAccumulatesWithoutInstancing()
    {
        $col = new TBehaviorCollection('assets');
        $ret = $col->attachBehavior('cacheBuster', ['class' => TCollectableBehavior::class, 'Tag' => 'a'], 5);
        $this->assertSame($col, $ret); // chains, does not return a behavior instance
        $this->assertSame(1, $col->getCount());
        $def = $col->getBehaviorDefinitions()[0];
        $this->assertSame('cacheBuster', $def['name']);
        $this->assertSame(5, $def['priority']);
    }

    public function testApplyToAttachesConfiguredBehavior()
    {
        $col = new TBehaviorCollection('assets');
        $col->attachBehavior('cacheBuster', ['class' => TCollectableBehavior::class, 'Tag' => 'x'], null);

        $target = new TComponent();
        $same = $col->applyTo($target);
        $this->assertSame($target, $same);

        $b = $target->asa('cacheBuster');
        $this->assertInstanceOf(TCollectableBehavior::class, $b);
        $this->assertSame('x', $b->getTag());
    }

    public function testApplyToGivesEachTargetItsOwnInstance()
    {
        $col = new TBehaviorCollection('assets');
        $col->attachBehavior('cacheBuster', ['class' => TCollectableBehavior::class, 'Tag' => 'shared'], null);

        $t1 = new TComponent();
        $t2 = new TComponent();
        $col->applyTo($t1);
        $col->applyTo($t2);

        $b1 = $t1->asa('cacheBuster');
        $b2 = $t2->asa('cacheBuster');
        $this->assertInstanceOf(TCollectableBehavior::class, $b1);
        $this->assertInstanceOf(TCollectableBehavior::class, $b2);
        $this->assertNotSame($b1, $b2); // fresh instance per target
    }

    public function testApplyToReplaysMultipleDefinitions()
    {
        $col = new TBehaviorCollection('assets');
        $col->attachBehavior('cacheBuster', ['class' => TCollectableBehavior::class, 'Tag' => '1'], null);
        $col->attachBehavior('gzip', ['class' => TCollectableBehavior::class, 'Tag' => '2'], null);

        $target = new TComponent();
        $col->applyTo($target);

        $this->assertSame('1', $target->asa('cacheBuster')->getTag());
        $this->assertSame('2', $target->asa('gzip')->getTag());
    }

    public function testApplyToWalksBehaviorHopSuffix()
    {
        // `@inner` navigates from the produced instance to its `inner` behavior,
        // then attaches `outer` onto that behavior (behavior-on-behavior).
        $col = new TBehaviorCollection('assets');
        $col->attachBehaviorTo('@inner', 'outer', ['class' => TCollectableBehavior::class, 'Tag' => 'z'], null);

        $target = new TComponent();
        $target->attachBehavior('inner', new TCollectableBehavior());
        $col->applyTo($target);

        $outer = $target->asa('inner')->asa('outer');
        $this->assertInstanceOf(TCollectableBehavior::class, $outer);
        $this->assertSame('z', $outer->getTag());
    }

    public function testApplyToSkipsDefinitionWhenHopFails()
    {
        $col = new TBehaviorCollection('assets');
        $col->attachBehaviorTo('@missing', 'outer', ['class' => TCollectableBehavior::class], null);

        $target = new TComponent();
        $col->applyTo($target); // no error; nothing to attach onto
        $this->assertNull($target->asa('outer'));
    }

    public function testWalkHops()
    {
        $target = new TComponent();
        $inner = $target->attachBehavior('inner', new TCollectableBehavior());
        $this->assertSame($target, TBehaviorCollection::walkHops($target, ''));
        $this->assertSame($inner, TBehaviorCollection::walkHops($target, '@inner'));
        $this->assertNull(TBehaviorCollection::walkHops($target, '@missing'));
    }

    public function testClear()
    {
        $col = new TBehaviorCollection('assets');
        $col->attachBehavior('cacheBuster', ['class' => TCollectableBehavior::class], null);
        $this->assertSame(1, $col->getCount());
        $col->clear();
        $this->assertSame(0, $col->getCount());
    }
}
