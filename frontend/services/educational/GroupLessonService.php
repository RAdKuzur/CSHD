<?php

namespace frontend\services\educational;

use common\models\scaffold\LessonTheme;
use common\models\scaffold\TrainingGroupLesson;
use common\repositories\educational\TrainingGroupLessonRepository;
use common\services\DatabaseServiceInterface;
use common\repositories\educational\TrainingGroupRepository;
use common\repositories\educational\VisitRepository;
use frontend\models\work\educational\training_group\TrainingGroupLessonWork;

class GroupLessonService implements DatabaseServiceInterface
{
    private TrainingGroupLessonRepository $repository;

    private TrainingGroupRepository $groupRepository;
    private VisitRepository $visitRepository;

    public function __construct(
        TrainingGroupLessonRepository $repository,
        TrainingGroupRepository $groupRepository,
        VisitRepository $visitRepository
    )
    {
        $this->repository = $repository;
        $this->groupRepository = $groupRepository;
        $this->visitRepository = $visitRepository;
    }

    public function isAvailableDelete($id)
    {
        $lessonThemes = $this->repository->checkDeleteAvailable(LessonTheme::tableName(), TrainingGroupLesson::tableName(), $id);

        return $lessonThemes;
    }

    public function delete($groupId, $lessonId)
    {
        return $this->deleteMany($groupId, [$lessonId]) === [];
    }

    /**
     * @return array Идентификаторы занятий, которые не удалось удалить.
     */
    public function deleteMany($groupId, array $lessonIds): array
    {
        if ($lessonIds === []) {
            return [];
        }

        return $this->groupRepository->withJournalLock($groupId, function () use ($groupId, $lessonIds) {
            $failedIds = [];
            $deletedIds = [];
            foreach (array_unique($lessonIds) as $lessonId) {
                /** @var TrainingGroupLessonWork|null $lesson */
                $lesson = $this->repository->get($lessonId);
                if (!$lesson || (int)$lesson->training_group_id !== (int)$groupId ||
                    count($this->isAvailableDelete($lessonId)) > 0 ||
                    !$this->repository->delete($lesson)) {
                    $failedIds[] = $lessonId;
                    continue;
                }

                $deletedIds[] = $lesson->id;
            }

            if ($deletedIds !== []) {
                $this->visitRepository->removeLessonsFromGroup($groupId, $deletedIds);
            }

            return $failedIds;
        });
    }
}
