<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Keyword;
use Illuminate\Http\Request;

class KeywordController extends Controller
{
    public function index()
    {
        return view('customer.keywords.index');
    }

    public function getAll()
    {

        $keywords = auth('customer')->user()->keywords()->select(['id', 'word'])->orderByDesc('created_at');
        return datatables()->of($keywords)


            ->addColumn('action',function(Keyword $q){
                return "<a class='btn btn-sm btn-info' href='".route('customer.keywords.edit', [$q->id])."'>Edit</a> &nbsp; &nbsp;".
                    '<button class="btn btn-sm btn-danger" data-message="Are you sure you want to delete this keyword?"
                                        data-action='.route('customer.keywords.destroy',[$q]).'
                                        data-input={"_method":"delete"}
                                        data-toggle="modal" data-target="#modal-confirm">Delete</button>' ;
            })
            ->rawColumns(['contacts','action','type'])
            ->toJson();
    }

    public function create()
    {

        return view('customer.keywords.create');
    }

    public function store(Request $request)
    {

        $request->validate([
            'word' => 'required',
        ]);



        auth('customer')->user()->keywords()->create($request->all());
        return back()->with('success', 'keyword successfully created');
    }
    public function edit(Keyword $keyword)
    {
        $data['keyword'] = $keyword;

        return view('customer.keywords.edit',$data);
    }
    public function update(Keyword $keyword, Request $request)
    {

        $request->validate([
            'word' => 'required',
        ]);


        $keyword->update($request->all());

        return back()->with('success', 'Keyword successfully updated');
    }
    public function destroy(Keyword $keyword){

        $customer_keyword = auth('customer')->user()->keywords()->where('id',$keyword->id)->first();

        if(!$customer_keyword){
            return redirect()->back()->with('fail','Invalid keyword');
        }
        $keyword->delete();

        return back()->with('success','Keyword successfully deleted');
    }

}
