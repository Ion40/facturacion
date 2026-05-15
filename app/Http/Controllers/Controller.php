<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponseHelper;

abstract class Controller extends \Illuminate\Routing\Controller
{
    use ApiResponseHelper;
}
