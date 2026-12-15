from openpyxl import load_workbook
import csv
a=list(load_workbook('attendance.xlsx',read_only=True).active.values)
b=list(csv.reader(open('attendance.csv',encoding='utf-8-sig')))
assert len(a)==len(b)==2 and len(a[0])==6 and [list(map(str,r))for r in a]==b
assert 'غیبت موجه' in a[1] and a[1][5]
print('XLSX and CSV match:',a[0], 'status',a[1][4])
