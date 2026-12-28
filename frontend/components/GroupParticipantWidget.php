<?php

namespace frontend\components;

use yii\base\Widget;
use yii\helpers\Json;
use yii\helpers\Url;

class GroupParticipantWidget extends Widget
{
    public const GROUP_VIEW = '@frontend/components/views/_groups_grid';
    public const GROUP_PARTICIPANT_VIEW = '@frontend/components/views/_group-participant_grid';
    public $config;
    public $model;
    public $dataProviderGroup;
    public $dataProviderParticipant;
    public $nomenclature;
    public $transferGroups;
    public $groupCheckOption;
    public $groupParticipantOption;
    public function init()
    {
        parent::init();
        if ($this->config == NULL) {
            throw new \InvalidArgumentException('Attribute config must be set.');
        }
        if ($this->config['participantUrl'] == NULL) {
            throw new \InvalidArgumentException('Attribute participantUrl must be set.');
        }
        if ($this->config['groupUrl'] == NULL) {
            throw new \InvalidArgumentException('Attribute groupUrl must be set.');
        }
    }
    public function run(){
        $this->script();
        return $this->render('GroupParticipant',
        [
            'dataProviderGroup' => $this->dataProviderGroup,
            'model' => $this->model,
            'dataProviderParticipant' => $this->dataProviderParticipant,
            'nomenclature' => $this->nomenclature,
            'transferGroups' => $this->transferGroups,
            'groupCheckOption' => $this->groupCheckOption,
            'groupParticipantOption' => $this->groupParticipantOption,
        ]);
    }
    public function script()
    {
        $this->groupParticipantScript($this->config['participantUrl']);
        $this->groupScript($this->config['groupUrl']);
        $this->searchScripts();
    }

    // Добавляем новые методы для обработки поиска
    private function searchScripts()
    {
        $this->registerGroupSearchScript();
        $this->registerParticipantSearchScript();
    }

    private function registerGroupSearchScript()
    {
        $js = <<<JS
        // Обработка поиска по группам
        $('#group-search').on('input', function() {
            var searchTerm = $(this).val().toLowerCase();
            
            $('.training-group .grid-view table tbody tr').each(function() {
                var rowText = $(this).text().toLowerCase();
                $(this).toggle(rowText.indexOf(searchTerm) > -1);
            });
        });
        JS;

        $this->getView()->registerJs($js);
    }

    private function registerParticipantSearchScript()
    {
        $js = <<<JS
        // Обработка поиска по участникам
        $('#participant-search').on('input', function() {
            var searchTerm = $(this).val().toLowerCase();
            
            $('.training-group-participant .grid-view table tbody tr').each(function() {
                var rowText = $(this).text().toLowerCase();
                $(this).toggle(rowText.indexOf(searchTerm) > -1);
            });
        });
        JS;

        $this->getView()->registerJs($js);
    }

    public function groupScript($groupUrl){
        //группы 'order/order-training/get-group-by-branch'
        $this->getView()->registerJs("$('#branch-dropdown').on('change', function() {
        var branchId = $(this).val();
        $.ajax({
            url:'" . Url::to([$groupUrl]) . "',
            type: 'GET',
            data: { 
                branch: branchId ,
            },
            success: function(data) {
                var gridView = $('.training-group .grid-view'); 
                gridView.html(data.gridHtml); // Обновляем HTML GridView
            },
            error: function() {
                alert('Ошибка при загрузке данных.');
            }
        });
    });");
    }
    public function groupParticipantScript($participantUrl)
    {
        $modelId = (int)($this->model->id ?? 0);
        $templateSelector = Json::htmlEncode($this->config['templateSelector'] ?? null);
        $url = Json::htmlEncode(Url::to([$participantUrl]));
        $this->getView()->registerJs(<<<JS
        const templateSelector = $templateSelector;
        let participantRequest;
        function reloadParticipants() {
            const groupIds = $('.group-checkbox:checked').map(function () {
                return $(this).data('id');
            }).get();
            const data = {
                groupIds: JSON.stringify(groupIds),
                modelId: $modelId,
                nomenclature: $('#order-number-dropdown').val()
            };
            const grid = $('.training-group-participant .grid-view').first();
            if (templateSelector) {
                data.templateId = $(templateSelector).val();
                grid.empty();
            }
            if (participantRequest) {
                participantRequest.abort();
            }
            participantRequest = $.get($url, data)
                .done(function (response) {
                    grid.html(response.gridHtml);
                })
                .fail(function (_, status) {
                    if (status !== 'abort') {
                        alert('Ошибка при загрузке данных.');
                    }
                });
        }
        $(document).on('change', '.group-checkbox', reloadParticipants);
        if (templateSelector) {
            $(templateSelector).on('change', reloadParticipants);
            reloadParticipants();
        } else {
            $(window).on('load', reloadParticipants);
        }
        JS);
    }
}
