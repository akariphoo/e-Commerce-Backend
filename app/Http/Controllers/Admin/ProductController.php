<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSize;
use App\Models\TempImage;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['productImages', 'productSizes'])->orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 200,
            'products' => $products
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'price' => 'required|integer',
            'category_id' => 'required|integer',
            'brand_id' => 'required|integer',
            'sku' => 'required|unique:products,sku',
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }

        $product = new Product();
        $product->title = $request->title;
        $product->price = $request->price;
        $product->compare_price = $request->compare_price;
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;
        $product->sku = $request->sku;
        $product->qty = $request->qty;
        $product->barcode = $request->barcode;
        $product->description = $request->description;
        $product->short_description = $request->short_description;
        $product->status = $request->status;
        $product->is_featured = $request->is_featured;

        $product->save();
        if (!empty($request->sizes)) {
            foreach ($request->sizes as $sizeId) {
                $productSize = new ProductSize();
                $productSize->size_id = $sizeId;
                $productSize->product_id = $product->id;
                $productSize->save();
            }
        }

        if (!empty($request->gallery)) {
            foreach ($request->gallery as $key => $tempImageId) {
                $tempImage = TempImage::find($tempImageId);

                // large Thumbnail
                $extArray = explode('.', $tempImage->name);
                $ext = end($extArray);
                $rand = rand(1000, 10000);

                $imageName = $product->id . '-' . $rand . time() . '_' . $ext;
                $manager = new ImageManager(['driver' => 'gd']);
                $img = $manager->make(public_path('uploads/temp/' . $tempImage->name));
                $img->resize(1200, null, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
                $img->save(public_path('uploads/products/large/' . $imageName));

                // small Thumbnail
                $manager = new ImageManager(['driver' => 'gd']);
                $img = $manager->make(public_path('uploads/temp/' . $tempImage->name));
                $img->fit(400, 460);
                $img->save(public_path('uploads/temp/thumb/' . $imageName));

                $productImage = new ProductImage();
                $productImage->image = $imageName;
                $productImage->product_id = $product->id;
                $productImage->save();

                if ($key == 0) {
                    $product->image = $imageName;
                    $product->save();
                }
            }
        }

        return response()->json([
            'status' => 200,
            'message' => "Product Added Successfully!",
            'data' => $product
        ], 200);
    }


    public function show($id)
    {
        $product = Product::with(['productImages', 'productSizes'])->find($id);

        if ($product == null) {
            return response()->json([
                'status' => 404,
                'message' => "Prouct Not Found!"
            ], 404);
        }

        $productSizes = $product->productSizes()->pluck('size_id');

        return response()->json([
            'status' => 200,
            'product' => $product,
            'productSizes' => $productSizes
        ], 200);
    }


    public function update($id, Request $request)
    {
        $product = Product::find($id);

        if ($product == null) {
            return response()->json([
                'status' => 404,
                'message' => "Prouct Not Found!"
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'price' => 'required|integer',
            'category_id' => 'required|integer',
            'brand_id' => 'required|integer',
            'sku' => 'required|unique:products,sku,' . $id,
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }

        $product->title = $request->title;
        $product->price = $request->price;
        $product->compare_price = $request->compare_price;
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;
        $product->sku = $request->sku;
        $product->qty = $request->qty;
        $product->barcode = $request->barcode;
        $product->description = $request->description;
        $product->short_description = $request->short_description;
        $product->status = $request->status;
        $product->is_featured = $request->is_featured;

        $product->save();

        if (!empty($request->sizes)) {
            ProductSize::where('product_id', $product->id)->delete();

            foreach ($request->sizes as $sizeId) {
                $productSize = new ProductSize();
                $productSize->size_id = $sizeId;
                $productSize->product_id = $product->id;
                $productSize->save();
            }
        }

        return response()->json([
            'status' => 200,
            'message' => "Product Updated Successfully!",
            'data' => $product
        ], 200);
    }


    public function destroy($id)
    {
        $product = Product::with('productImages')->find($id);

        if ($product == null) {
            return response()->json([
                'status' => 404,
                'message' => "Prouct Not Found!"
            ], 404);
        }

        if ($product->productImages()) {
            foreach ($product->productImages() as $productImage) {
                File::delete(public_path('uploads/products/large/' . $productImage->image));
                File::delete(public_path('uploads/products/small/' . $productImage->image));
            }
        }

        $product->delete();


        return response()->json([
            'status' => 200,
            'message' => "Product Deleted Successfully!"
        ], 200);
    }

    public function saveProductImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:png,jpg,jpeg,gif'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        $image = $request->file('image');
        $imageName = $request->product_id . '-' . time() . '.' . $image->extension();

        // large Thumbnail
        $manager = new ImageManager(['driver' => 'gd']);
        $img = $manager->make($image->getPathName());
        $img->resize(1200, null, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        });
        $img->save(public_path('uploads/products/large/' . $imageName));

        // small Thumbnail
        $manager = new ImageManager(['driver' => 'gd']);
        $img = $manager->make(public_path('uploads/products/large/' . $imageName));
        $img->fit(400, 460);
        $img->save(public_path('uploads/products/small/' . $imageName));

        // Insert a record in product_images
        $productImage = new ProductImage();
        $productImage->image = $imageName;
        $productImage->product_id = $request->product_id;
        $productImage->save();

        return response()->json([
            'status' => 200,
            'message' => 'Image has been uploaded Successfully!',
            'data' => $productImage
        ], 200);
    }

    public function updateDefaultImage(Request $request)
    {
        $product = Product::find($request->product_id);
        $product->image = $request->image;
        $product->save();

        return response()->json([
            'status' => 200,
            'message' => 'Product default image changed Successfully!',
        ], 200);
    }

    public function deleteProductImage($id)
    {
        $productImage = ProductImage::find($id);
        if ($productImage == null) {
            return response()->json([
                'status' => 404,
                'message' => 'Image Not Found!',
            ], 404);
        }

        File::delete(public_path('uploads/products/large/' . $productImage->image));
        File::delete(public_path('uploads/products/small/' . $productImage->image));

        $productImage->delete();

        return response()->json([
            'status' => 200,
            'message' => 'Product image deleted Successfully!',
        ], 200);
    }
}
