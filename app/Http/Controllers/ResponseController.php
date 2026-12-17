<?php
namespace App\Http\Controllers;
use App\Models\{Poll,PollResponse};
use App\Http\Requests\{FilterRequest,ActionRequest};
use App\Services\{ResponseFilter,CsvService,StatisticsService};
class ResponseController extends Controller {
    public function index(FilterRequest $request,Poll $poll,ResponseFilter $filter) {
        return view('admin.responses',['poll'=>$poll,'responses'=>$filter->query($poll->id,$request->validated())->with(['link','answers'])->orderByDesc('id')->paginate(20)->withQueryString(),'links'=>$poll->links()->withTrashed()->get()]);
    }
    public function exclude(ActionRequest $request,Poll $poll,PollResponse $response) {
        abort_if($poll->trashed(),404); abort_unless($response->poll_id===$poll->id,404);
        $response->update(['excluded'=>$request->boolean('excluded')]);
        return back()->with('success','Отметка исключения изменена');
    }
    public function export(FilterRequest $request,Poll $poll,CsvService $service) { return $service->stream($poll,$request->validated()); }
    public function stats(FilterRequest $request,Poll $poll,StatisticsService $service) {
        return view('admin.stats',['poll'=>$poll,'stats'=>$service->get($poll,$request->validated()),'links'=>$poll->links()->withTrashed()->get()]);
    }
    public function api(Poll $poll,StatisticsService $service) { return response()->json($service->get($poll)); }
}
