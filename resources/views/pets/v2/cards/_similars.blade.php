<x-pet.v2.match-deck :pet="$pet" />

<x-pet.v2.case-review-credits :pet="$pet" />

{{-- Moderators only: a review list around this pet in one click. --}}
<x-review-lists.pet-lists :pet="$pet" />
