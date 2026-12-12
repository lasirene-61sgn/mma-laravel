<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EventProgrammeController extends Controller
{
    public function __construct(
        protected CustomerController $customerController
    ) {
    }

    public function index(Request $request)
    {
        return $this->customerController->eventProgrammes($request);
    }

    public function show(Request $request, int $id)
    {
        return $this->customerController->showEventProgramme($request, $id);
    }

    public function register(Request $request, int $id)
    {
        return $this->customerController->registerEventProgramme($request, $id);
    }

    public function updatePayment(Request $request, int $id)
    {
        return $this->customerController->updateEventProgrammePayment($request, $id);
    }

    public function cancel(Request $request, int $id)
    {
        return $this->customerController->cancelEventProgramme($request, $id);
    }
}
