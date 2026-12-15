<?php
namespace addon\fubi_console\controller;

use app\event\controller\PluginBaseController;
use think\facade\Db;

/**
 * @title Fubiyun 内容管理（新闻 / 公告）
 */
class AdminContentController extends PluginBaseController
{
    private function conf($kind)
    {
        if ($kind === 'news') {
            return [
                'table'      => 'idcsmart_addon_idcsmart_news',
                'type_table' => 'idcsmart_addon_idcsmart_news_type',
                'fk'         => 'addon_idcsmart_news_type_id',
                'label'      => '新闻',
            ];
        }
        if ($kind === 'announcement') {
            return [
                'table'      => 'idcsmart_addon_idcsmart_announcement',
                'type_table' => 'idcsmart_addon_idcsmart_announcement_type',
                'fk'         => 'addon_idcsmart_announcement_type_id',
                'label'      => '公告',
            ];
        }
        return null;
    }

    private function kind()
    {
        $kind = (string) $this->request->param('kind', '');
        $conf = $this->conf($kind);
        if (!$conf) {
            abort(404, '内容类型不存在');
        }
        return [$kind, $conf];
    }

    /**
     * @title 获取内容列表与分类
     * @url /{DIR_ADMIN}/v1/fubi_console/content/:kind
     * @method GET
     */
    public function contentList()
    {
        list($kind, $conf) = $this->kind();
        $keyword = trim((string) $this->request->param('keyword', ''));
        $typeId  = (int) $this->request->param('type_id', 0);

        $query = Db::table($conf['table'])->alias('a')
            ->leftJoin($conf['type_table'] . ' t', 't.id=a.' . $conf['fk'])
            ->field('a.id,a.' . $conf['fk'] . ' type_id,t.name type_name,a.title,a.img,a.hidden,a.is_top,a.create_time,a.update_time');

        if ($keyword !== '') {
            $query->whereLike('a.title', '%' . $keyword . '%');
        }
        if ($typeId > 0) {
            $query->where('a.' . $conf['fk'], $typeId);
        }

        $list = $query->order('a.is_top', 'desc')->order('a.create_time', 'desc')->limit(200)->select()->toArray();
        $types = Db::table($conf['type_table'])->alias('t')
            ->field('t.id,t.name,COUNT(a.id) cnt')
            ->leftJoin($conf['table'] . ' a', 'a.' . $conf['fk'] . '=t.id')
            ->group('t.id,t.name')
            ->order('t.id', 'asc')
            ->select()->toArray();

        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => [
                'kind'  => $kind,
                'list'  => $list,
                'types' => $types,
            ],
        ]);
    }

    /**
     * @title 获取内容详情
     * @url /{DIR_ADMIN}/v1/fubi_console/content/:kind/detail
     * @method GET
     */
    public function contentDetail()
    {
        list($kind, $conf) = $this->kind();
        $id = (int) $this->request->param('id', 0);
        if ($id <= 0) {
            return json(['status' => 400, 'msg' => '缺少内容 ID']);
        }
        $item = Db::table($conf['table'])->where('id', $id)->find();
        if (!$item) {
            return json(['status' => 404, 'msg' => $conf['label'] . '不存在']);
        }
        $type = Db::table($conf['type_table'])->where('id', $item[$conf['fk']])->find();
        $item['type_name'] = $type ? $type['name'] : '';
        return json(['status' => 200, 'msg' => 'success', 'data' => ['item' => $item]]);
    }

    /**
     * @title 保存内容
     * @url /{DIR_ADMIN}/v1/fubi_console/content/:kind
     * @method POST
     */
    public function saveContent()
    {
        list($kind, $conf) = $this->kind();
        $id      = (int) $this->request->param('id', 0);
        $title   = trim((string) $this->request->param('title', ''));
        $typeId  = (int) $this->request->param('type_id', 0);
        $img     = trim((string) $this->request->param('img', ''));
        $hidden  = (int) $this->request->param('hidden', 0) ? 1 : 0;
        $isTop   = (int) $this->request->param('is_top', 0) ? 1 : 0;
        $encoded = (string) $this->request->param('content_b64', '');
        $content = $encoded !== '' ? base64_decode($encoded) : (string) $this->request->param('content', '');

        if ($title === '') {
            return json(['status' => 400, 'msg' => '请填写标题']);
        }
        if ($typeId <= 0 || !Db::table($conf['type_table'])->where('id', $typeId)->find()) {
            return json(['status' => 400, 'msg' => '请选择有效分类']);
        }
        if ($content === false) {
            $content = '';
        }

        $now = time();
        $data = [
            $conf['fk']    => $typeId,
            'title'         => $title,
            'content'       => $content,
            'keywords'      => trim((string) $this->request->param('keywords', '')),
            'img'           => $img,
            'hidden'        => $hidden,
            'is_top'        => $isTop,
            'top_time'      => $isTop ? $now : 0,
            'update_time'   => $now,
        ];

        if ($id > 0) {
            $exists = Db::table($conf['table'])->where('id', $id)->find();
            if (!$exists) {
                return json(['status' => 404, 'msg' => $conf['label'] . '不存在']);
            }
            Db::table($conf['table'])->where('id', $id)->update($data);
        } else {
            $data['create_time'] = $now;
            $data['admin_id']    = function_exists('get_admin_id') ? (int) get_admin_id() : 1;
            $data['read']        = 0;
            $data['attachment']  = '';
            $data['cron_release'] = 0;
            $data['cron_release_time'] = 0;
            $id = (int) Db::table($conf['table'])->insertGetId($data);
        }

        return json(['status' => 200, 'msg' => $conf['label'] . '已保存', 'data' => ['id' => $id]]);
    }

    /**
     * @title 删除内容
     * @url /{DIR_ADMIN}/v1/fubi_console/content/:kind
     * @method DELETE
     */
    public function deleteContent()
    {
        list($kind, $conf) = $this->kind();
        $id = (int) $this->request->param('id', 0);
        if ($id <= 0) {
            return json(['status' => 400, 'msg' => '缺少内容 ID']);
        }
        Db::table($conf['table'])->where('id', $id)->delete();
        return json(['status' => 200, 'msg' => $conf['label'] . '已删除']);
    }

    /**
     * @title 新增/重命名分类
     * @url /{DIR_ADMIN}/v1/fubi_console/content/:kind/type
     * @method POST
     */
    public function saveType()
    {
        list($kind, $conf) = $this->kind();
        $id   = (int) $this->request->param('id', 0);
        $name = trim((string) $this->request->param('name', ''));
        if ($name === '') {
            return json(['status' => 400, 'msg' => '请填写分类名称']);
        }
        $now = time();
        if ($id > 0) {
            Db::table($conf['type_table'])->where('id', $id)->update([
                'name' => $name,
                'update_time' => $now,
            ]);
        } else {
            $id = (int) Db::table($conf['type_table'])->insertGetId([
                'name' => $name,
                'admin_id' => function_exists('get_admin_id') ? (int) get_admin_id() : 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        }
        return json(['status' => 200, 'msg' => '分类已保存', 'data' => ['id' => $id]]);
    }

    /**
     * @title 删除分类
     * @url /{DIR_ADMIN}/v1/fubi_console/content/:kind/type
     * @method DELETE
     */
    public function deleteType()
    {
        list($kind, $conf) = $this->kind();
        $id = (int) $this->request->param('id', 0);
        if ($id <= 0) {
            return json(['status' => 400, 'msg' => '缺少分类 ID']);
        }
        $count = Db::table($conf['table'])->where($conf['fk'], $id)->count();
        if ($count > 0) {
            return json(['status' => 400, 'msg' => '该分类下还有内容，不能删除']);
        }
        Db::table($conf['type_table'])->where('id', $id)->delete();
        return json(['status' => 200, 'msg' => '分类已删除']);
    }
}
