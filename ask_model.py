# ask_model.py
# -*- coding: utf-8 -*-
import os
import sys


from openai import OpenAI

def ask(question):
    api_key = os.getenv("DASHSCOPE_API_KEY")
    if not api_key:
        raise RuntimeError("请先设置 DASHSCOPE_API_KEY 环境变量。")

    client = OpenAI(
        api_key=api_key,
        base_url="https://dashscope.aliyuncs.com/compatible-mode/v1"
    )

    messages = [{"role": "user", "content": question}]

    response = client.chat.completions.create(
        model="qwen-omni-turbo",
        messages=messages,
        stream=False
    )

    answer = response.choices[0].message.content
    return answer

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("错误：未提供问题参数。")
        sys.exit(1)

    question = sys.argv[1]
    answer = ask(question)
    print(answer)
