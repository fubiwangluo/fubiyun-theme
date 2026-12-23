<?php
namespace addon\fubi_console\controller\clientarea;

use addon\fubi_console\logic\FubiConsoleLogic;
use think\facade\Db;
use app\common\model\HostModel;
use app\common\model\HostIpModel;
use app\common\model\UpstreamProductModel;

/**
 * @title Fubiyun 控制台配置（前台，免登录）
 */
class IndexController
{
    /**
     * @title 获取板块开关与 SEO 配置
     * @url /console/v1/fubi_console/config
     * @method GET
     */
    public function getConfig()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => $logic->fullConfig(),
        ]);
    }

    /**
     * @title 获取前台展示的轮播图
     * @url /console/v1/fubi_console/carousel
     * @method GET
     */
    public function getCarousel()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        $list = array_map(function ($item) {
            return [
                'id'    => (int) $item['id'],
                'title' => (string) $item['title'],
                'img'   => (string) $item['img'],
                'img_mobile' => (string) ($item['img_mobile'] ?? ''),
                'url'   => (string) $item['url'],
                'sort'  => (int) $item['sort'],
            ];
        }, $logic->carouselList(true));

        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $list],
        ]);
    }

    /**
     * @title 获取首页公告弹窗
     * @url /console/v1/fubi_console/notice
     * @method GET
     */
    public function getNotice()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => $logic->notice(),
        ]);
    }

    /**
     * @title 获取前台六宫格入口
     * @url /console/v1/fubi_console/grid
     * @method GET
     */
    public function getGrid()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        $list = array_map(function ($item) {
            return [
                'slot' => (int) $item['slot'],
                'title' => (string) $item['title'],
                'subtitle' => (string) $item['subtitle'],
                'url' => (string) $item['url'],
                'icon' => (string) $item['icon'],
                'theme' => (string) $item['theme'],
            ];
        }, $logic->gridList(true));

        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $list],
        ]);
    }

    /**
     * @title 获取前台页面文案
     * @url /console/v1/fubi_console/site_settings
     * @method GET
     */
    public function getSiteSettings()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => $logic->siteTextPublic(),
        ]);
    }

    /**
     * @title 获取前台资质与荣誉
     * @url /console/v1/fubi_console/honors
     * @method GET
     */
    public function getHonors()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        $list = array_map(function ($item) {
            return [
                'id'    => (int) $item['id'],
                'title' => (string) $item['title'],
                'img'   => (string) $item['img'],
            ];
        }, $logic->honorList(true));
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $list],
        ]);
    }

    /**
     * @title 获取全部一级商品分组（含暂无商品的空分组）
     * @url /console/v1/fubi_console/product_groups/first
     * @method GET
     */
    public function getProductGroupsFirst()
    {
        $rows = Db::table('idcsmart_product_group')
            ->where('parent_id', 0)
            ->where('hidden', 0)
            ->field('id,name,hidden,type,description')
            ->order('order', 'desc')
            ->order('id', 'asc')
            ->select()
            ->toArray();
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['hidden'] = (int) $row['hidden'];
            $row['customfield'] = ['multi_language' => false];
        }
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $rows, 'count' => count($rows)],
        ]);
    }

    /**
     * @title 获取全部二级商品分组（含暂无商品的空分组）
     * @url /console/v1/fubi_console/product_groups/second
     * @method GET
     */
    public function getProductGroupsSecond()
    {
        $id = (int) request()->param('id', -1);
        $query = Db::table('idcsmart_product_group')->where('hidden', 0);
        if ($id > 0) {
            $query->where('parent_id', $id);
        } else {
            $query->where('parent_id', '>', 0);
        }
        $rows = $query->field('id,name,parent_id,hidden,type,description')
            ->order('order', 'desc')
            ->order('id', 'asc')
            ->select()
            ->toArray();
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['parent_id'] = (int) $row['parent_id'];
            $row['hidden'] = (int) $row['hidden'];
            $row['customfield'] = ['multi_language' => false];
        }
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $rows, 'count' => count($rows)],
        ]);
    }

    /**
     * @title 获取当前客户产品 IP（上游产品缺少本地 IP 时触发同步）
     * @url /console/v1/fubi_console/host_ips
     * @method GET
     */
    public function getHostIps()
    {
        $clientId = (int) get_client_id();
        if ($clientId <= 0) {
            return json(['status' => 401, 'msg' => '请先登录', 'data' => new \stdClass()]);
        }
        $idsParam = request()->param('ids', '');
        $ids = is_array($idsParam) ? $idsParam : explode(',', (string) $idsParam);
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return json(['status' => 200, 'msg' => 'success', 'data' => new \stdClass()]);
        }
        $ids = array_slice($ids, 0, 50);
        $hosts = HostModel::whereIn('id', $ids)
            ->where('client_id', $clientId)
            ->where('is_delete', 0)
            ->field('id,product_id,status')
            ->select()
            ->toArray();
        $upstreamProductIds = [];
        if ($hosts) {
            $upstreamProductIds = UpstreamProductModel::whereIn('product_id', array_column($hosts, 'product_id'))
                ->column('product_id');
            $upstreamProductIds = array_map('intval', $upstreamProductIds);
        }
        $out = [];
        foreach ($hosts as $host) {
            $hostId = (int) $host['id'];
            $ipRow = HostIpModel::where('host_id', $hostId)->find();
            $dedicate = trim((string) ($ipRow['dedicate_ip'] ?? ''));
            if ($dedicate === '' && in_array((int) $host['product_id'], $upstreamProductIds, true)
                && in_array((string) $host['status'], ['Active', 'Suspended'], true)) {
                try {
                    (new HostModel())->syncAccount($hostId);
                } catch (\Throwable $e) {
                }
                $ipRow = HostIpModel::where('host_id', $hostId)->find();
                $dedicate = trim((string) ($ipRow['dedicate_ip'] ?? ''));
            }
            $assign = trim((string) ($ipRow['assign_ip'] ?? ''));
            $all = [];
            if ($dedicate !== '') {
                $all[] = $dedicate;
            }
            if ($assign !== '') {
                foreach (explode(',', $assign) as $item) {
                    $item = trim($item);
                    if ($item !== '' && !in_array($item, $all, true)) {
                        $all[] = $item;
                    }
                }
            }
            $out[(string) $hostId] = [
                'ip' => $dedicate,
                'assign_ip' => $assign,
                'ip_num' => count($all) ?: (int) ($ipRow['ip_num'] ?? 0),
                'all_ip' => $all,
            ];
        }
        return json(['status' => 200, 'msg' => 'success', 'data' => $out]);
    }
}
