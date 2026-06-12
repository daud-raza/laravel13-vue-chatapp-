<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Group\CreateGroupRequest;
use App\Http\Requests\Group\GroupMembersRequest;
use App\Http\Requests\Group\UpdateGroupRequest;
use App\Http\Requests\Group\UploadGroupPhotoRequest;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\GroupResource;
use App\Services\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function __construct(private readonly GroupService $groupService) {}

    public function index(Request $request): JsonResponse
    {
        $groups = $this->groupService->listUserGroups(
            $request->user(),
            $request->query('search'),
            (int) $request->query('per_page', 20),
        );

        return response()->json(ConversationResource::collection($groups)->response()->getData(true));
    }

    public function store(CreateGroupRequest $request): JsonResponse
    {
        $group = $this->groupService->createGroup(
            $request->user(),
            $request->only(['name', 'description']),
            $request->input('member_ids', []),
            $request->file('photo'),
        );

        $group->loadCount('participants')->load('creator');

        return response()->json(['group' => new GroupResource($group)], 201);
    }

    public function show(Request $request, int $group): JsonResponse
    {
        $model = $this->groupService->getGroup($group, $request->user());

        return response()->json(['group' => new GroupResource($model)]);
    }

    public function update(UpdateGroupRequest $request, int $group): JsonResponse
    {
        $model = $this->groupService->getGroup($group, $request->user());
        $this->authorize('manageGroup', $model);

        $updated = $this->groupService->updateGroup($model, $request->validated());

        return response()->json(['group' => new GroupResource($updated)]);
    }

    public function destroy(Request $request, int $group): JsonResponse
    {
        $model = $this->groupService->getGroup($group, $request->user());
        $this->authorize('manageGroup', $model);

        $this->groupService->deleteGroup($model);

        return response()->json(['message' => 'Group deleted.']);
    }

    // ─── Members ───────────────────────────────────────────────────────────

    public function addMembers(GroupMembersRequest $request, int $group): JsonResponse
    {
        $model = $this->groupService->getGroup($group, $request->user());
        $this->authorize('manageGroup', $model);

        $added = $this->groupService->addMembers($model, $request->input('member_ids'));

        return response()->json([
            'message'   => count($added) . ' member(s) added.',
            'added_ids' => $added,
            'group'     => new GroupResource($this->groupService->getGroup($group, $request->user())),
        ]);
    }

    public function removeMembers(GroupMembersRequest $request, int $group): JsonResponse
    {
        $model = $this->groupService->getGroup($group, $request->user());
        $this->authorize('manageGroup', $model);

        $removed = $this->groupService->removeMembers($model, $request->input('member_ids'));

        return response()->json([
            'message'     => count($removed) . ' member(s) removed.',
            'removed_ids' => $removed,
            'group'       => new GroupResource($this->groupService->getGroup($group, $request->user())),
        ]);
    }

    // ─── Photo ─────────────────────────────────────────────────────────────

    public function uploadPhoto(UploadGroupPhotoRequest $request, int $group): JsonResponse
    {
        $model = $this->groupService->getGroup($group, $request->user());
        $this->authorize('manageGroup', $model);

        $updated = $this->groupService->updatePhoto($model, $request->file('photo'));

        return response()->json(['group' => new GroupResource($updated)]);
    }

    public function deletePhoto(Request $request, int $group): JsonResponse
    {
        $model = $this->groupService->getGroup($group, $request->user());
        $this->authorize('manageGroup', $model);

        $updated = $this->groupService->deletePhoto($model);

        return response()->json(['group' => new GroupResource($updated)]);
    }
}
