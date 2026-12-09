<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Helpers\Validator;
use TelMe\Services\MerchantService;
use TelMe\Services\RadiusService;

final class RestaurantController
{
    private MerchantService $merchants;
    private RadiusService $radius;

    public function __construct()
    {
        $this->merchants = new MerchantService();
        $this->radius = new RadiusService();
    }

    public function campus(Request $request): void
    {
        Response::success('Informasi lokasi kampus.', $this->radius->getCampusConfig());
    }

    public function index(Request $request): void
    {
        $q = Validator::str($request->query('q', ''));
        $lat = $request->query('lat');
        $lng = $request->query('lng');

        $uLat = is_numeric($lat) ? (float)$lat : null;
        $uLng = is_numeric($lng) ? (float)$lng : null;

        $list = $this->merchants->listWithinRadius($q !== '' ? $q : null, $uLat, $uLng);
        Response::success('Daftar restoran dalam radius 2 km.', [
            'campus' => $this->radius->getCampusConfig(),
            'restaurants' => $list,
        ]);
    }

    public function show(Request $request): void
    {
        $id = $request->paramInt('id');
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $uLat = is_numeric($lat) ? (float)$lat : null;
        $uLng = is_numeric($lng) ? (float)$lng : null;

        $detail = $this->merchants->getRestaurantDetail($id, $uLat, $uLng);
        Response::success('Detail restoran.', $detail);
    }
}
