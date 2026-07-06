# detect.py
import sys
import os
import json
import shutil
from ultralytics import YOLO
import io
import logging

real_stdout = sys.__stdout__  # 保留真实 stdout 给 shell_exec

def suppress_yolov8_output():
    logging.getLogger("ultralytics").setLevel(logging.CRITICAL)
    sys.stdout = io.StringIO()
    sys.stderr = io.StringIO()

def choose_model(image_path):
    """
    简单示例：根据图片名判断灾害类型（你可以使用AI或规则提取关键词等更复杂逻辑）
    """
    filename = os.path.basename(image_path).lower()
    if "fire" in filename or "minor_damage" in filename:
        return "weights/fire_model/best.pt"
    elif "flooding" in filename:
        return "weights/flooding_model/best.pt"
    else:
        return "weights/earthquake_model/best.pt"

def main():
    try:
        if len(sys.argv) < 2:
            print(json.dumps({"status": "error", "message": "No image path provided"}, ensure_ascii=False), file=real_stdout)
            return

        image_path = sys.argv[1]
        if not os.path.exists(image_path):
            print(json.dumps({"status": "error", "message": "Image not found"}, ensure_ascii=False), file=real_stdout)
            return

        suppress_yolov8_output()

        model_path = choose_model(image_path)
        model = YOLO(model_path)

        results = model.predict(
            source=image_path,
            save=True,
            save_txt=False,
            save_conf=False,
            exist_ok=True,
            verbose=False
        )

        labels = []
        for r in results:
            names = r.names
            boxes = r.boxes
            for b in boxes:
                cls_id = int(b.cls)
                labels.append(names[cls_id])

        filename = os.path.basename(image_path)
        saved_img_path = os.path.join("runs", "detect", "predict", filename)
        output_path = os.path.join("results", filename)
        os.makedirs("results", exist_ok=True)
        if os.path.exists(saved_img_path):
            shutil.copy(saved_img_path, output_path)

        print(json.dumps({
            "status": "ok",
            "detections": labels if labels else ["未检测到灾害"],
            "result_image": output_path
        }, ensure_ascii=False), file=real_stdout)

    except Exception as e:
        print(json.dumps({"status": "error", "message": str(e)}, ensure_ascii=False), file=real_stdout)

if __name__ == "__main__":
    main()
