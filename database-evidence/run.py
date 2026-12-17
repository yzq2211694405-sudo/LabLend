"""Run from the Laravel root. Requires the local LabLend MySQL admin option file."""
import os, subprocess as sp, secrets, pathlib, datetime, xml.etree.ElementTree as ET
P=pathlib.Path
out=P('database-evidence')
admin=P.home()/'.local/share/lablend/admin.cnf'
assert admin.is_file() and P('artisan').is_file()
if P('bootstrap/cache/config.php').exists(): raise RuntimeError('Clear cached Laravel config before testing.')
name='lltest'+secrets.token_hex(8)
pw=secrets.token_hex(32)
env=dict(os.environ,DB_CONNECTION='mysql',DB_HOST='127.0.0.1',DB_PORT='3307',DB_DATABASE=name,DB_USERNAME=name,DB_PASSWORD=pw,DB_URL='',DB_SOCKET='',APP_ENV='testing',APP_CONFIG_CACHE=str(out.resolve()/('config-'+name+'.php')),SESSION_DRIVER='array',CACHE_STORE='array',QUEUE_CONNECTION='sync',BCRYPT_ROUNDS='4')
def sql(q):
 return sp.run(['mysql','--defaults-file='+str(admin),'-BN'],input=q,text=True,check=True,capture_output=True).stdout.strip()
def snapshot():
 tables='users labs lab_bookings equipment_categories equipment equipment_loans equipment_loan_items maintenance_records'.split()
 return sql(' UNION ALL '.join(f"SELECT '{t}', COUNT(*) FROM lablend.{t}" for t in tables))
def run(*args):
 r=sp.run(args,env=env,text=True,stdout=sp.PIPE,stderr=sp.STDOUT)
 txt=r.stdout.replace(pw,'[redacted]').replace(str(P.cwd()),'.')
 print(txt)
 with (out/'run.log').open('a') as f:f.write('$ '+' '.join(args)+'\n'+txt+'\n')
 r.check_returncode()
 return txt
before=snapshot()
(out/'run.log').write_text(datetime.datetime.now().astimezone().isoformat()+'\nMySQL '+sql('SELECT VERSION()')+'\nIsolated schema '+name+'\nLocal lablend counts before\n'+before+'\n')
sql(f"CREATE DATABASE {name} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER '{name}'@'127.0.0.1' IDENTIFIED BY '{pw}'; GRANT ALL ON {name}.* TO '{name}'@'127.0.0.1';")
try:
 run('php','-v')
 run('php','artisan','--version')
 run('php','artisan','migrate','--no-interaction')
 run('php','artisan','migrate:rollback','--no-interaction')
 assert sql(f"SELECT count(*) FROM information_schema.tables WHERE table_schema='{name}'")=='1'
 run('php','artisan','migrate','--no-interaction')
 run('php','artisan','migrate:status')
 probes=run('php','database-evidence/probes.php')
 (out/'probes.txt').write_text(probes)
 run('vendor/bin/phpunit','--colors=never','--testdox','--log-junit','database-evidence/results.xml','tests/Feature/DatabaseIntegrityTest.php','tests/Feature/DemoDataTest.php','tests/Feature/LabLendRelationsTest.php','tests/Feature/MaintenanceWorkflowTest.php')
 xml=out/'results.xml'
 xml.write_text(xml.read_text().replace(str(P.cwd())+'/',''))
 assert len(ET.parse(xml).findall('.//testcase'))>=24
finally:
 sql(f"DROP DATABASE {name}; DROP USER '{name}'@'127.0.0.1';")
 after=snapshot()
 with (out/'run.log').open('a') as f:f.write('Temporary database and account removed.\nLocal lablend counts after\n'+after+'\n')
 assert before==after
