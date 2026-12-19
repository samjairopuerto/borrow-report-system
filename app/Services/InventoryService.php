<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\TrackingType;
use App\Exceptions\DomainRuleException;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;

/** Item and category maintenance. */
class InventoryService
{
    use LocksRows;

    public function __construct(private AvailabilityService $availability, private AuditLogger $audit) {}

    public function createItem(array $data, User $actor): Item
    {
        DomainRuleException::unless($actor->isStaff(), 'Only staff can manage inventory.');

        return $this->atomic(function () use ($data, $actor) {
            $item = Item::create($this->normalise($data));
            $this->audit->change($actor, 'item.created', $item, null, $item->only($item->getFillable()));

            return $item;
        });
    }

    public function updateItem(Item $item, array $data, User $actor): Item
    {
        DomainRuleException::unless($actor->isStaff(), 'Only staff can manage inventory.');

        return $this->atomic(function () use ($item, $data, $actor) {
            $item = $this->lockItems([$item->id])->first();
            $data = $this->normalise($data);

            DomainRuleException::unless(
                $data['tracking'] === $item->tracking->value || ! $item->borrowItems()->exists(),
                'The tracking type cannot change once an item has loan history.'
            );

            $committed = $this->availability->committed($item);
            DomainRuleException::unless($data['quantity_total'] >= $committed, "{$committed} unit(s) are reserved or out, so the total cannot be lower.");

            $before = $item->only($item->getFillable());
            $item->update($data);
            $this->audit->change($actor, 'item.updated', $item, $before, $item->only($item->getFillable()));

            return $item;
        });
    }

    public function setStatus(Item $item, ItemStatus $status, User $actor, ?string $notes): Item
    {
        DomainRuleException::unless($actor->isStaff(), 'Only staff can manage inventory.');
        DomainRuleException::unless(in_array($status, ItemStatus::manual(), true), 'Reserved and checked out are set by the loan process.');

        return $this->atomic(function () use ($item, $status, $actor, $notes) {
            $item = $this->lockItems([$item->id])->first();

            if ($status !== ItemStatus::Available) {
                DomainRuleException::unless(
                    ! $item->borrowItems()->out()->exists(),
                    'This item is checked out. Process the return first (you can mark it lost or damaged there).'
                );
            }
            if ($status === ItemStatus::Retired) {
                DomainRuleException::unless($this->availability->committed($item) === 0, 'Release or cancel its open reservations before retiring it.');
            }

            $before = $item->status->value;
            $item->forceFill(['status' => $status])->save();

            if ($status === ItemStatus::Available) {
                $this->availability->syncStatus($item);
            }

            $this->audit->change($actor, 'item.status_changed', $item, ['status' => $before], ['status' => $item->status->value], $notes);

            return $item;
        });
    }

    /**
     * Items with loan history are retired so records stay readable; never-used
     * entries are soft-deleted. Nothing is ever physically removed.
     *
     * @return string 'retired' or 'deleted'
     */
    public function removeItem(Item $item, User $actor): string
    {
        DomainRuleException::unless($actor->isStaff(), 'Only staff can manage inventory.');

        return $this->atomic(function () use ($item, $actor) {
            $item = $this->lockItems([$item->id])->first();
            DomainRuleException::unless($this->availability->committed($item) === 0, 'This item is reserved or checked out.');

            if ($item->borrowItems()->exists()) {
                $before = $item->status->value;
                $item->forceFill(['status' => ItemStatus::Retired])->save();
                $this->audit->change($actor, 'item.retired', $item, ['status' => $before], ['status' => 'retired'], 'Has loan history; retired instead of deleted.');

                return 'retired';
            }

            $item->delete();
            $this->audit->change($actor, 'item.deleted', $item, $item->only($item->getFillable()), null);

            return 'deleted';
        });
    }

    public function saveCategory(?Category $category, array $data, User $actor): Category
    {
        DomainRuleException::unless($actor->isStaff(), 'Only staff can manage categories.');

        return $this->atomic(function () use ($category, $data, $actor) {
            $category ??= new Category;
            $before = $category->exists ? $category->only($category->getFillable()) : null;
            $category->fill($data)->save();
            $this->audit->change($actor, $before ? 'category.updated' : 'category.created', $category, $before, $category->only($category->getFillable()));

            return $category;
        });
    }

    public function deleteCategory(Category $category, User $actor): void
    {
        DomainRuleException::unless($actor->isStaff(), 'Only staff can manage categories.');

        $this->atomic(function () use ($category, $actor) {
            DomainRuleException::unless(! $category->items()->exists(), 'Move or remove the items in this category first.');
            $category->delete();
            $this->audit->change($actor, 'category.deleted', $category, $category->only($category->getFillable()), null);
        });
    }

    private function normalise(array $data): array
    {
        if (($data['tracking'] ?? null) === TrackingType::Serialized->value) {
            $data['quantity_total'] = 1;
        }
        $data['serial_number'] = ($data['serial_number'] ?? null) ?: null;

        return $data;
    }
}
